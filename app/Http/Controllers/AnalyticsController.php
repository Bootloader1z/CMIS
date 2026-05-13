<?php

namespace App\Http\Controllers;

use App\Models\TasFile;
use App\Models\TrafficViolation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
    public function index()
    {
        $tasFiles       = TasFile::all();
        $completeCount  = $tasFiles->where('symbols', 'complete')->count();
        $incompleteCount= $tasFiles->where('symbols', 'incomplete')->count();

        $violationsData = TasFile::select(DB::raw('violation, count(*) as count'))
            ->groupBy('violation')->get();

        return view('analytics', [
            'chartData'    => [
                ['label' => 'Complete',   'value' => $completeCount],
                ['label' => 'Incomplete', 'value' => $incompleteCount],
            ],
            'yearsWithData'=> TasFile::distinct()->selectRaw('YEAR(date_received) as year')->pluck('year'),
            'labels'       => $violationsData->pluck('violation')->toArray(),
            'data'         => $violationsData->pluck('count')->toArray(),
        ]);
    }

    public function getChartData()
    {
        $data = TasFile::select(
            DB::raw('MONTH(date_received) as month'),
            DB::raw('COUNT(*) as count')
        )->groupBy(DB::raw('MONTH(date_received)'))->get();

        return response()->json($data);
    }

    public function monthlyVehicleType(Request $request)
    {
        $selected   = $request->input('month');
        $comparison = $request->input('comparison_month');

        $fetch = fn($month) => TasFile::select(
            DB::raw("DATE_FORMAT(date_received, '%Y-%m') as month"),
            'typeofvehicle',
            DB::raw('COUNT(*) as total')
        )->whereRaw("DATE_FORMAT(date_received, '%Y-%m') = ?", [$month])
         ->groupBy('month', 'typeofvehicle')->get();

        $chart = [];
        foreach ($fetch($selected) as $row)   $chart[$row->typeofvehicle]['selected']   = $row->total;
        foreach ($fetch($comparison) as $row) $chart[$row->typeofvehicle]['comparison'] = $row->total;

        $labels = array_keys($chart);
        return response()->json([
            'labels'   => $labels,
            'datasets' => [
                ['label' => 'Selected Month',    'data' => array_map(fn($v) => $v['selected']   ?? 0, $chart), 'backgroundColor' => 'rgba(255,99,132,0.2)',  'borderColor' => 'rgba(255,99,132,1)',  'borderWidth' => 1],
                ['label' => 'Comparison Month',  'data' => array_map(fn($v) => $v['comparison'] ?? 0, $chart), 'backgroundColor' => 'rgba(54,162,235,0.2)', 'borderColor' => 'rgba(54,162,235,1)', 'borderWidth' => 1],
            ],
        ]);
    }

    public function dateReceivedData(Request $request)
    {
        $request->validate(['month' => 'required|date_format:Y-m']);
        [$year, $month] = explode('-', $request->month);

        $data = TasFile::whereMonth('date_received', $month)
            ->whereYear('date_received', $year)->get()
            ->groupBy(fn($i) => Carbon::parse($i->date_received)->format('Y-m-d'))
            ->map(fn($g) => $g->count())
            ->map(fn($count, $date) => ['date' => $date, 'count' => $count])
            ->values();

        return response()->json($data);
    }

    public function pieChartData(Request $request)
    {
        try {
            $query = TasFile::query();
            if ($month = $request->query('month')) {
                $query->whereMonth('date_received', Carbon::parse($month)->month)
                      ->whereYear('date_received',  Carbon::parse($month)->year);
            }

            $counts = [];
            foreach ($query->get() as $file) {
                foreach (explode(',', $file->violation) as $code) {
                    $code = trim($code, '[]" ');
                    if ($code) $counts[$code] = ($counts[$code] ?? 0) + 1;
                }
            }

            $result = TrafficViolation::whereIn('code', array_keys($counts))->get()
                ->map(fn($v) => ['code' => $v->code, 'violation' => $v->violation, 'count' => $counts[$v->code] ?? 0]);

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('AnalyticsController@pieChartData: '.$e->getMessage());
            return response()->json(['error' => 'Failed.'], 500);
        }
    }

    public function violationRankings(Request $request)
    {
        $page    = (int) $request->query('page', 1);
        $perPage = 10;
        $counts  = [];

        foreach (TasFile::all() as $file) {
            preg_match_all('/"(.*?)"|([A-Za-z0-9\s]+(?:\s+AND\s+[A-Za-z0-9\s]+)*)/', $file->violation, $m);
            foreach (array_merge($m[1], $m[2]) as $el) {
                foreach (explode(',', $el) as $sub) {
                    $sub = trim($sub);
                    if ($sub) $counts[$sub] = ($counts[$sub] ?? 0) + 1;
                }
            }
        }

        arsort($counts);
        $total   = count($counts);
        $sliced  = array_slice($counts, ($page - 1) * $perPage, $perPage, true);

        $data = [];
        foreach ($sliced as $code => $count) {
            $v = TrafficViolation::where('code', $code)->first();
            if ($v) $data[] = ['violation' => $v->violation, 'count' => $count];
        }

        return response()->json([
            'data'       => $data,
            'pagination' => ['current_page' => $page, 'last_page' => ceil($total / $perPage), 'per_page' => $perPage, 'total' => $total],
        ]);
    }
}
