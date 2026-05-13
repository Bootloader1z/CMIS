<?php

namespace App\Http\Controllers;

use App\Models\ApprehendingOfficer;
use App\Models\department;
use App\Models\TrafficViolation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReferenceController extends Controller
{
    // ---- Departments ------------------------------------------------

    public function departmentIndex()
    {
        return view('ao.adddep');
    }

    public function departmentEdit()
    {
        return view('ao.editdep', ['deps' => department::all()]);
    }

    public function departmentStore(Request $request)
    {
        $request->validate(['department' => 'required|string']);

        if (department::where('department', $request->department)->exists()) {
            return back()->with('error', 'Department already exists.');
        }

        try {
            DB::beginTransaction();
            department::create([
                'dep_unique' => Str::random(10),
                'department' => $request->department,
            ]);
            DB::commit();
            return back()->with('success', 'Department created.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function departmentUpdate(Request $request, $id)
    {
        $request->validate(['department' => 'required|string']);
        department::findOrFail($id)->update(['department' => $request->department]);
        return back()->with('success', 'Department updated.');
    }

    // ---- Officers ---------------------------------------------------

    public function officerIndex()
    {
        return view('ao.addoffi', ['departments' => department::all()]);
    }

    public function officerEdit()
    {
        return view('ao.editoffi', ['officers' => ApprehendingOfficer::all()]);
    }

    public function officerStore(Request $request)
    {
        $request->validate([
            'officer'    => 'required|string',
            'department' => 'required|string',
        ]);

        if (ApprehendingOfficer::where('officer', $request->officer)->where('department', $request->department)->exists()) {
            return back()->with('error', 'Officer already exists.');
        }

        try {
            DB::beginTransaction();
            ApprehendingOfficer::create([
                'officer'    => $request->officer,
                'department' => $request->department,
            ]);
            DB::commit();
            return back()->with('success', 'Officer created.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function officerUpdate(Request $request, $id)
    {
        $request->validate([
            'officer'    => 'required|string',
            'department' => 'required|string',
            'statusis'   => 'required|string',
        ]);
        ApprehendingOfficer::findOrFail($id)->update([
            'officer'    => $request->officer,
            'department' => $request->department,
            'isactive'   => $request->statusis,
        ]);
        return back()->with('success', 'Officer updated.');
    }

    public function officerDetails($id)
    {
        return view('ao.detailsoffi', ['officer' => ApprehendingOfficer::findOrFail($id)]);
    }

    // ---- Violations -------------------------------------------------

    public function violationIndex()
    {
        return view('ao.addvio');
    }

    public function violationEdit()
    {
        return view('ao.editvio', ['violations' => TrafficViolation::orderBy('code')->get()]);
    }

    public function violationStore(Request $request)
    {
        $request->validate([
            'code'      => 'required|string',
            'violation' => 'required|string',
        ]);

        try {
            DB::beginTransaction();
            TrafficViolation::create([
                'code'      => $request->code,
                'violation' => $request->violation,
            ]);
            DB::commit();
            return back()->with('success', 'Violation created.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function violationUpdate(Request $request, $id)
    {
        $request->validate([
            'code'      => 'required|string',
            'violation' => 'required|string',
        ]);
        TrafficViolation::findOrFail($id)->update([
            'code'      => $request->code,
            'violation' => $request->violation,
        ]);
        return back()->with('success', 'Violation updated.');
    }

    public function violationDetails($id)
    {
        return view('ao.detailsviolation', ['violation' => TrafficViolation::findOrFail($id)]);
    }
}
