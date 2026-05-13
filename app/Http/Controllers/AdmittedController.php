<?php

namespace App\Http\Controllers;

use App\Models\admitted;
use App\Models\ApprehendingOfficer;
use App\Models\TrafficViolation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdmittedController extends Controller
{
    public function manage()
    {
        return view('admitted.manage', [
            'officers'   => ApprehendingOfficer::select('officer', 'department')->get(),
            'violations' => TrafficViolation::orderBy('code')->get(),
        ]);
    }

    public function view()
    {
        $admitted = admitted::orderByDesc('admittedno')->get();
        foreach ($admitted as $admit) {
            $admit->checkCompleteness();
            $admit->relatedofficer   = ApprehendingOfficer::where('officer', $admit->apprehending_officer)->get();
            $admit->remarks          = $this->decodeRemarks($admit->remarks);
            $admit->relatedViolations = $this->resolveViolations($admit->violation);
        }
        return view('admitted.view', compact('admitted'));
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'top'                  => 'nullable|string',
                'admittedno'           => 'nullable|string',
                'driver'               => 'required|string',
                'apprehending_officer' => 'required|string',
                'violation'            => 'required|string',
                'transaction_no'       => 'nullable|string',
                'contact_no'           => 'required|string',
                'plate_no'             => 'required|string',
                'date_received'        => 'required|date',
                'file_attachment'      => 'nullable|array',
                'file_attachment.*'    => 'nullable|file|max:5120',
            ]);

            if (admitted::where('admittedno', $data['admittedno'])->exists()) {
                return back()->with('error', 'Admitted no. already exists.');
            }

            DB::beginTransaction();
            $record = new admitted([
                'admittedno'           => 'CS-'.date('Y').'-'.$data['admittedno'],
                'top'                  => $data['top'],
                'driver'               => $data['driver'],
                'apprehending_officer' => $data['apprehending_officer'],
                'violation'            => json_encode(explode(', ', $data['violation'])),
                'date_received'        => $data['date_received'],
                'transaction_no'       => $data['transaction_no'] ? 'TRX-LETAS-'.$data['transaction_no'] : null,
                'plate_no'             => $data['plate_no'],
                'contact_no'           => $data['contact_no'],
            ]);

            if ($request->hasFile('file_attachment')) {
                $paths = [];
                $cx = 1;
                foreach ($request->file('file_attachment') as $file) {
                    $name = $data['admittedno'].'_documents_'.$cx.'_'.time();
                    $file->storeAs('attachments', $name, 'public');
                    $paths[] = 'attachments/'.$name;
                    $cx++;
                }
                $record->file_attach = json_encode($paths);
            }

            $record->save();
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
        $record = admitted::findOrFail($id);
        return view('admitted.detailsview', [
            'admitted'         => $record,
            'relatedOfficers'  => ApprehendingOfficer::where('officer', $record->apprehending_officer)->get(),
            'relatedViolations'=> $this->resolveViolations(json_decode($record->violation, true)),
            'remarks'          => array_reverse($this->decodeRemarks($record->remarks)),
        ]);
    }

    public function detailsEdit($id)
    {
        $record  = admitted::findOrFail($id);
        $remarks = array_reverse($this->decodeRemarks($record->remarks));
        return view('admitted.detailsedit', [
            'recentViolationsToday' => $record,
            'officers'              => ApprehendingOfficer::where('officer', $record->apprehending_officer)->get(),
            'violationz'            => TrafficViolation::orderBy('code')->get(),
            'remarks'               => $remarks,
        ]);
    }

    public function update(Request $request, $id)
    {
        try {
            $record   = admitted::findOrFail($id);
            $original = $record->getOriginal();

            $data = $request->validate([
                'admittedno'            => 'nullable|string|max:255',
                'top'                   => 'nullable|string|max:255',
                'driver'                => 'nullable|string|max:255',
                'apprehending_officer'  => 'nullable|string|max:255',
                'violation'             => 'nullable|array',
                'transaction_no'        => 'nullable|string|max:255',
                'date_received'         => 'nullable|date',
                'plate_no'              => 'nullable|string|max:255',
                'contact_no'            => 'nullable|string|max:255',
                'remarks.*.text'        => 'nullable|string',
                'file_attach_existing.*'=> 'nullable|file',
                'fine_fee'              => 'nullable|numeric',
                'typeofvehicle'         => 'nullable|string|max:255',
                'status'                => 'nullable|string|in:in-progress,closed,settled',
            ]);

            if ($request->hasFile('file_attach_existing')) {
                $existing = json_decode($record->file_attach, true) ?? [];
                $cx = count($existing) + 1;
                foreach ($request->file('file_attach_existing') as $file) {
                    $name = 'CS-'.$record->admittedno.'_documents_'.$cx.'_'.time();
                    $file->storeAs('attachments', $name, 'public');
                    $existing[] = 'attachments/'.$name;
                    $cx++;
                }
                $record->file_attach = json_encode($existing);
            }

            if (isset($data['remarks'])) {
                $data['remarks'] = json_encode(array_column($data['remarks'], 'text'));
            }

            if (!empty($data['violation'])) {
                $existing = json_decode($record->violation, true) ?? [];
                $new = array_filter($data['violation']);
                $data['violation'] = json_encode(array_unique(array_merge($existing, $new)));
            }

            $record->update($data);

            $changes = collect($data)->filter(fn($v, $k) => isset($original[$k]) && $record->$k != $original[$k])
                ->map(fn($v, $k) => ['old_value' => $original[$k], 'new_value' => $v])->toArray();
            if ($changes) $record->logHistory('updated', $changes);

            return response()->json(['success' => 'Updated successfully.']);
        } catch (\Exception $e) {
            Log::error('AdmittedController@update: '.$e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        admitted::findOrFail($id)->update(['status' => $request->status]);
        return back()->with('success', 'Status updated.');
    }

    public function finishCase(Request $request, $id)
    {
        admitted::findOrFail($id)->update(['status' => 'closed', 'fine_fee' => $request->fine_fee]);
        return $request->expectsJson()
            ? response()->json(['success' => 'Case closed.'])
            : back()->with('success', 'Case closed.');
    }

    public function destroy($id)
    {
        admitted::findOrFail($id)->delete();
        return response()->json(['success' => 'Deleted.']);
    }

    public function saveRemarks(Request $request)
    {
        $request->validate([
            'remarks'         => 'required|string',
            'admitted_dataid' => 'required|exists:admitteds,id',
        ]);
        return $this->appendRemark(admitted::findOrFail($request->admitted_dataid), $request->remarks);
    }

    public function deleteRemark(Request $request)
    {
        return $this->removeRemark(admitted::findOrFail($request->violation_id), $request->index);
    }

    public function deleteViolation(Request $request, $id)
    {
        $record = admitted::findOrFail($id);
        $violations = json_decode($record->violation, true) ?? [];
        array_splice($violations, $request->index, 1);
        $record->update(['violation' => json_encode($violations)]);
        return response()->json(['message' => 'Deleted.', 'violations' => $violations]);
    }

    public function removeAttachment(Request $request, $id)
    {
        return $this->detachFile(admitted::findOrFail($id), $request->attachment);
    }

    public function uploadFile(Request $request, $id)
    {
        $request->validate(['file_attach.*' => 'required|file|mimes:pdf,doc,docx']);
        $record   = admitted::findOrFail($id);
        $existing = json_decode($record->file_attach, true) ?? [];
        $cx = count($existing) + 1;
        foreach ($request->file('file_attach') as $file) {
            $name = 'CS-'.$record->admittedno.'_documents_'.$cx.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->storeAs('attachments', $name, 'public');
            $existing[] = 'attachments/'.$name;
            $cx++;
        }
        $record->update(['file_attach' => json_encode($existing)]);
        return back()->with('success', 'File uploaded.');
    }

    public function editIndex()
    {
        $records = admitted::orderByDesc('admittedno')->get();
        foreach ($records as $r) {
            $r->checkCompleteness();
            $r->relatedofficer = ApprehendingOfficer::where('officer', $r->apprehending_officer)->get();
        }
        return view('admitted.edit', [
            'recentViolationsToday' => $records,
            'codes'                 => TrafficViolation::all(),
            'officers'              => ApprehendingOfficer::all(),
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
