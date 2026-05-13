<?php

namespace App\Http\Controllers;

use App\Models\TasFile;
use App\Models\ApprehendingOfficer;
use App\Models\TrafficViolation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TasController extends Controller
{
    public function manage()
    {
        return view('tas.manage', [
            'officers'   => ApprehendingOfficer::select('officer', 'department')->get(),
            'violations' => TrafficViolation::orderBy('code')->get(),
        ]);
    }

    public function view()
    {
        $tasFiles = TasFile::orderByDesc('case_no')->get();
        foreach ($tasFiles as $tasFile) {
            $tasFile->checkCompleteness();
            $tasFile->relatedofficer   = ApprehendingOfficer::where('officer', $tasFile->apprehending_officer)->get();
            $tasFile->remarks          = $this->decodeRemarks($tasFile->remarks);
            $tasFile->relatedViolations = $this->resolveViolations($tasFile->violation);
        }
        return view('tas.view', compact('tasFiles'));
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'case_no'              => 'required|string',
                'top'                  => 'nullable|string',
                'driver'               => 'required|string',
                'apprehending_officer' => 'required|string',
                'violation'            => 'required|string',
                'transaction_no'       => 'nullable|string',
                'date_received'        => 'required|date',
                'contact_no'           => 'required|string',
                'plate_no'             => 'required|string',
                'status'               => 'nullable|string|in:closed,in-progress,settled',
                'file_attachment'      => 'nullable|array',
                'file_attachment.*'    => 'nullable|file|max:512000',
                'typeofvehicle'        => 'required|string',
            ]);

            if (TasFile::where('case_no', $data['case_no'])->exists()) {
                return back()->with('error', 'Case no. already exists.');
            }

            DB::beginTransaction();
            $tasFile = new TasFile([
                'case_no'              => $data['case_no'],
                'top'                  => $data['top'],
                'driver'               => $data['driver'],
                'apprehending_officer' => $data['apprehending_officer'],
                'violation'            => json_encode(explode(', ', $data['violation'])),
                'transaction_no'       => $data['transaction_no'] ? 'TRX-LETAS-'.$data['transaction_no'] : null,
                'plate_no'             => $data['plate_no'],
                'date_received'        => $data['date_received'],
                'contact_no'           => $data['contact_no'],
                'status'               => $data['status'],
                'typeofvehicle'        => $data['typeofvehicle'],
            ]);

            $tasFile->file_attach = $this->storeAttachments($request, 'CS-'.$data['case_no']);
            $tasFile->save();
            DB::commit();

            return back()->with('success', 'Form submitted successfully!');
        } catch (ValidationException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function details($id)
    {
        $tasFile = TasFile::findOrFail($id);
        return view('tas.detailsview', [
            'tasFile'          => $tasFile,
            'relatedOfficers'  => ApprehendingOfficer::where('officer', $tasFile->apprehending_officer)->get(),
            'relatedViolations'=> $this->resolveViolations(json_decode($tasFile->violation, true)),
            'remarks'          => array_reverse($this->decodeRemarks($tasFile->remarks)),
        ]);
    }

    public function detailsEdit($id)
    {
        $record = TasFile::findOrFail($id);
        $remarks = array_reverse($this->decodeRemarks($record->remarks));
        return view('tas.detailsedit', [
            'recentViolationsToday' => $record,
            'officers'              => ApprehendingOfficer::where('officer', $record->apprehending_officer)->get(),
            'violationz'            => TrafficViolation::orderBy('code')->get(),
            'remarks'               => $remarks,
            'fullname'              => Auth::user()->fullname,
            'user'                  => Auth::user(),
        ]);
    }

    public function update(Request $request, $id)
    {
        try {
            $tasFile = TasFile::findOrFail($id);
            $original = $tasFile->getOriginal();

            $data = $request->validate([
                'case_no'              => 'nullable|string|max:255',
                'top'                  => 'nullable|string|max:255',
                'driver'               => 'nullable|string|max:255',
                'apprehending_officer' => 'nullable|string|max:255',
                'violation'            => 'nullable|array',
                'transaction_no'       => 'nullable|string|max:255',
                'date_received'        => 'nullable|date',
                'plate_no'             => 'nullable|string|max:255',
                'contact_no'           => 'nullable|string|max:255',
                'remarks.*.text'       => 'nullable|string',
                'file_attach_existing.*'=> 'nullable|file',
                'fine_fee'             => 'nullable|numeric',
                'typeofvehicle'        => 'nullable|string|max:255',
                'status'               => 'nullable|string|in:in-progress,closed,settled',
            ]);

            if ($request->hasFile('file_attach_existing')) {
                $existing = json_decode($tasFile->file_attach, true) ?? [];
                $tasFile->file_attach = json_encode(
                    array_merge($existing, $this->storeFilesRaw($request->file('file_attach_existing'), 'CS-'.$tasFile->case_no, count($existing)))
                );
            }

            if (isset($data['remarks'])) {
                $data['remarks'] = json_encode(array_column($data['remarks'], 'text'));
            }

            if (!empty($data['violation'])) {
                $existing = json_decode($tasFile->violation, true) ?? [];
                $new = array_filter($data['violation']);
                $data['violation'] = json_encode(array_unique(array_merge($existing, $new)));
            }

            if (isset($data['transaction_no']) && $data['transaction_no'] !== $tasFile->transaction_no) {
                $data['transaction_no'] = 'TRX-LETAS-'.ltrim(preg_replace('/^TRX-LETAS-/', '', $data['transaction_no']), 'TRX-LETAS-');
            } else {
                unset($data['transaction_no']);
            }

            $tasFile->update($data);

            $changes = collect($data)->filter(fn($v, $k) => isset($original[$k]) && $tasFile->$k != $original[$k])
                ->map(fn($v, $k) => ['old_value' => $original[$k], 'new_value' => $v])->toArray();
            if ($changes) $tasFile->logHistory('updated', $changes);

            return back()->with('success', 'Updated successfully.');
        } catch (\Exception $e) {
            Log::error('TasController@update: '.$e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        TasFile::findOrFail($id)->update(['status' => $request->status]);
        return back()->with('success', 'Status updated.');
    }

    public function finishCase(Request $request, $id)
    {
        $tasFile = TasFile::findOrFail($id);
        $tasFile->update(['status' => 'settled', 'fine_fee' => $request->fine_fee]);
        return $request->expectsJson()
            ? response()->json(['success' => 'Case closed.'])
            : back()->with('success', 'Case closed.');
    }

    public function destroy($id)
    {
        TasFile::findOrFail($id)->delete();
        return response()->json(['success' => 'Deleted.']);
    }

    public function saveRemarks(Request $request)
    {
        $request->validate([
            'remarks'     => 'required|string',
            'tas_file_id' => 'required|exists:tas_files,id',
        ]);
        return $this->appendRemark(TasFile::findOrFail($request->tas_file_id), $request->remarks);
    }

    public function deleteRemark(Request $request)
    {
        return $this->removeRemark(TasFile::findOrFail($request->violation_id), $request->index);
    }

    public function updateViolation(Request $request, $id)
    {
        $tasFile = TasFile::findOrFail($id);
        $violations = json_decode($tasFile->violation, true) ?? [];
        $violations[$request->index] = $request->violation;
        $tasFile->update(['violation' => json_encode($violations)]);
        return response()->json(['message' => 'Updated.', 'violations' => $violations]);
    }

    public function deleteViolation(Request $request, $id)
    {
        $tasFile = TasFile::findOrFail($id);
        $violations = json_decode($tasFile->violation, true) ?? [];
        array_splice($violations, $request->index, 1);
        $tasFile->update(['violation' => json_encode($violations)]);
        return response()->json(['message' => 'Deleted.', 'violations' => $violations]);
    }

    public function removeAttachment(Request $request, $id)
    {
        return $this->detachFile(TasFile::findOrFail($id), $request->attachment);
    }

    public function uploadFile(Request $request, $id)
    {
        $request->validate(['file_attach' => 'required|file|mimes:pdf,doc,docx|max:2048']);
        $tasFile = TasFile::findOrFail($id);
        $existing = json_decode($tasFile->file_attach, true) ?? [];
        $file = $request->file('file_attach');
        $name = 'CS-'.$tasFile->case_no.'_document_'.time().'.'.$file->getClientOriginalExtension();
        $file->storeAs('attachments', $name, 'public');
        $existing[] = 'attachments/'.$name;
        $tasFile->update(['file_attach' => json_encode($existing)]);
        return back()->with('success', 'File uploaded.');
    }

    public function editIndex()
    {
        $records = TasFile::orderByDesc('case_no')->get();
        foreach ($records as $r) {
            $r->checkCompleteness();
            $r->relatedofficer = ApprehendingOfficer::where('officer', $r->apprehending_officer)->get();
        }
        return view('tas.edit', [
            'recentViolationsToday' => $records,
            'violation'             => TrafficViolation::all(),
            'officers'              => ApprehendingOfficer::all(),
        ]);
    }

    public function print(Request $request, $id)
    {
        $tasFile = TasFile::findOrFail($id);
        $officers = ApprehendingOfficer::where('officer', $tasFile->apprehending_officer)->get();
        $relatedViolations = $this->resolveViolations(json_decode($tasFile->violation));

        $holidays = ['01-01','04-09','05-01','06-12','08-26','11-30','12-25','02-25','08-21','11-01','11-02','12-30'];
        $start = Carbon::now();
        $end   = clone $start;
        $days  = 3;
        while ($days > 0) {
            $end->addDay();
            if (!$end->isWeekend() && !in_array($end->format('m-d'), $holidays)) $days--;
        }

        $compactData = [
            'changes'          => $tasFile,
            'officers'         => $officers,
            'relatedViolations'=> $relatedViolations,
            'date'             => $start->format('F j, Y'),
            'hearing'          => $end->format('F j, Y'),
        ];

        $view = match($request->input('details')) {
            'motionrelease1' => 'sub.motionreleasep1',
            'motionrelease2' => 'sub.motionreleasep2',
            default          => 'sub.print',
        };

        return view($view, compact('tasFile', 'compactData'));
    }

    public function reports(Request $request)
    {
        $month     = $request->input('date_received', Carbon::now()->format('Y-m'));
        $start     = Carbon::parse($month.'-01')->startOfMonth();
        $end       = Carbon::parse($month.'-01')->endOfMonth();
        $tasFiles  = TasFile::whereBetween('date_received', [$start, $end])->get();
        $totalFine = 0;
        $allFines  = collect();

        foreach ($tasFiles as $f) {
            $codes = json_decode($f->violation);
            $related = $codes
                ? (is_array($codes) ? TrafficViolation::whereIn('code', $codes)->get() : TrafficViolation::where('code', $codes)->get())
                : collect();
            $fine = $related->sum('fine');
            $totalFine += $fine;
            $allFines = $allFines->merge($related->pluck('fine'));
            $f->relatedViolations = $related;
            $f->partialFinePerFile = $fine;
        }

        return view('sub.reports', [
            'tasFiles'             => $tasFiles,
            'monthYear'            => strtoupper(Carbon::parse($month)->format('F Y')),
            'totalFinePerViolation'=> $allFines,
            'totalFineForMonth'    => $totalFine,
        ]);
    }

    // ---- Shared helpers ------------------------------------------------

    private function decodeRemarks(mixed $raw): array
    {
        if (is_array($raw)) return $raw;
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function resolveViolations(mixed $raw): mixed
    {
        $codes = is_array($raw) ? $raw : json_decode($raw ?? '[]', true);
        if (empty($codes)) return collect();
        return is_array($codes)
            ? TrafficViolation::whereIn('code', $codes)->get()
            : TrafficViolation::where('code', $codes)->get();
    }

    private function storeAttachments(Request $request, string $prefix): ?string
    {
        if (!$request->hasFile('file_attachment')) return null;
        $paths = [];
        $cx = 1;
        foreach ($request->file('file_attachment') as $file) {
            $name = $prefix.'_documents_'.$cx.'_'.time();
            $file->storeAs('attachments', $name, 'public');
            $paths[] = 'attachments/'.$name;
            $cx++;
        }
        return json_encode($paths);
    }

    private function storeFilesRaw(array $files, string $prefix, int $offset): array
    {
        $paths = [];
        foreach ($files as $i => $file) {
            $name = $prefix.'_documents_'.($offset + $i + 1).'_'.time();
            $file->storeAs('attachments', $name, 'public');
            $paths[] = 'attachments/'.$name;
        }
        return $paths;
    }

    private function appendRemark(mixed $model, string $text): \Illuminate\Http\JsonResponse
    {
        try {
            $existing   = json_decode($model->remarks, true) ?? [];
            $timestamp  = Carbon::now('Asia/Manila')->format('g:ia m/d/y');
            $existing[] = $text.' - '.$timestamp.' - '.Auth::user()->fullname;
            DB::beginTransaction();
            $model->update(['remarks' => json_encode($existing)]);
            DB::commit();
            return response()->json(['message' => 'Remarks saved.'], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function removeRemark(mixed $model, int $index): \Illuminate\Http\JsonResponse
    {
        $remarks = json_decode($model->remarks, true);
        if (!is_array($remarks) || !array_key_exists($index, $remarks)) {
            return response()->json(['error' => 'Invalid index.'], 404);
        }
        unset($remarks[$index]);
        $model->update(['remarks' => json_encode(array_values($remarks))]);
        return response()->json(['success' => 'Deleted.']);
    }

    private function detachFile(mixed $model, ?string $path): \Illuminate\Http\JsonResponse
    {
        if (!$path) return response()->json(['error' => 'Missing attachment.'], 400);
        $attachments = json_decode($model->file_attach, true) ?? [];
        $key = array_search($path, $attachments);
        if ($key === false) return response()->json(['error' => 'Not found.'], 404);
        unset($attachments[$key]);
        $model->file_attach = json_encode(array_values($attachments));
        $model->save();
        Storage::delete($path);
        $model->checkCompleteness();
        return response()->json(['success' => 'Removed.']);
    }
}
