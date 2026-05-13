<?php

namespace App\Http\Controllers;

use App\Models\TasFile;
use App\Models\admitted;
use App\Models\ApprehendingOfficer;
use App\Models\TrafficViolation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function indexa(Request $request)
    {
        $revenueThisMonth    = TasFile::whereMonth('date_received', date('m'))->count();
        $previousMonthRevenue = TasFile::whereMonth('date_received', Carbon::now()->subMonth())->count();
        $recentActivity      = TasFile::whereDate('created_at', today())->latest()->take(5)->get();
        $customersThisYear   = TasFile::whereYear('date_received', now())->count();
        $averageSalesLastWeek = TasFile::whereBetween('created_at', [
            Carbon::now()->subDays(7)->startOfDay(),
            Carbon::now()->subDays(1)->endOfDay(),
        ])->count() / 7;

        $admittedData  = admitted::all();
        $tasFileData   = TasFile::all();
        $chartData     = $admittedData->map(fn($item) => [
            'name'             => $item->name,
            'violation_count'  => is_array(json_decode($item->violation)) ? count(json_decode($item->violation)) : 0,
            'transaction_date' => $item->transaction_date,
        ]);

        $departmentsData = ApprehendingOfficer::all();
        $salesToday      = TasFile::whereDate('created_at', today())->get();

        $limit   = request()->input('limit', 10);
        $officers = TasFile::leftJoin('apprehending_officers', 'tas_files.apprehending_officer', '=', 'apprehending_officers.officer')
            ->select('tas_files.apprehending_officer', 'apprehending_officers.department')
            ->selectRaw('COUNT(tas_files.apprehending_officer) as total_cases')
            ->selectRaw('GROUP_CONCAT(tas_files.case_no) as case_numbers')
            ->groupBy('tas_files.apprehending_officer', 'apprehending_officers.department')
            ->orderByDesc('total_cases')
            ->limit($limit)
            ->get();

        $departments = ApprehendingOfficer::select('department')->distinct()->get();
        $user        = Auth::user();
        $name        = $user->fullname ?? '';
        $department  = $user->department ?? '';

        $allMonths   = collect(range(1, 12))->map(fn($m) => ['month' => $m, 'record_count' => 0]);
        $countByMonth = TasFile::select(DB::raw('MONTH(date_received) as month'), DB::raw('COUNT(*) as record_count'))
            ->groupBy(DB::raw('MONTH(date_received)'))->get()->keyBy('month');
        $countByMonth = $allMonths->map(fn($m) => $countByMonth->has($m['month']) ? $countByMonth[$m['month']] : $m)
            ->sortBy('month')->values();

        $yearlyData = TasFile::select(
            DB::raw('IFNULL(YEAR(date_received), "Unknown") as year'),
            DB::raw('COUNT(*) as record_count')
        )->groupBy(DB::raw('IFNULL(YEAR(date_received), "Unknown")'))->get()->keyBy('year');

        $recentSalesTodayTasFile      = TasFile::whereDate('created_at', today())->orderByDesc('created_at')->paginate(10);
        $recentSalesTodayCaseAdmitted = admitted::whereDate('created_at', today())->orderByDesc('created_at')->paginate(10);

        return view('index', compact(
            'recentSalesTodayTasFile', 'recentSalesTodayCaseAdmitted', 'departments', 'officers',
            'yearlyData', 'countByMonth', 'name', 'department', 'departmentsData', 'tasFileData',
            'admittedData', 'chartData', 'recentActivity', 'salesToday', 'revenueThisMonth',
            'customersThisYear', 'averageSalesLastWeek'
        ));
    }

    public function showYearData($year)
    {
        $data = TasFile::whereYear('date_received', $year)->get();
        return view('yearlyData.show', compact('data', 'year'));
    }

    public function getViolations(Request $request)
    {
        $violations = TasFile::whereDate('created_at', $request->input('date'))->latest()->get();
        return response()->json(['violations' => $violations]);
    }

    public function getByDepartmentName($departmentName)
    {
        return response()->json(ApprehendingOfficer::where('department', $departmentName)->get());
    }

    public function filterOfficer()
    {
        $officers = ApprehendingOfficer::all();
        return response()->json($officers);
    }
}
