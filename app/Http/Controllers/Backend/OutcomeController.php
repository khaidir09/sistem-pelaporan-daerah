<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\IkkMaster;
use App\Models\Matter;
use Illuminate\Http\Request;
use App\Models\Outcome;

class OutcomeController extends Controller
{
    public function index()
    {
        $ikkMaster = IkkMaster::orderBy('matter_id', 'asc')->get();
        return view('outcome.index', compact('ikkMaster'));
    }

    public function create()
    {
        $matters = Matter::all();
        $agencies = Agency::orderBy('name')->get();
        return view('outcome.create', compact('matters', 'agencies'));
    }

    public function store(Request $request)
    {
        $data = [
            'matter_id' => $request->matter_id,
            'urutan' => $request->urutan,
            'ikk_outcome' => $request->ikk_outcome,
            'calculation_type' => $request->calculation_type,
        ];

        if ($request->calculation_type === 'formula' || $request->calculation_type === 'deviasi') {
            $data['definisi_pembilang'] = $request->definisi_pembilang;
            $data['definisi_penyebut'] = $request->definisi_penyebut;
        } elseif ($request->calculation_type === 'checklist') {
            $data['calculation_meta'] = json_encode(['questions' => $request->calculation_meta['questions']]);
        }

        $ikkMaster = IkkMaster::create($data);

        if ($request->filled('agency_id')) {
            $ikkMaster->agencies()->sync([$request->agency_id]);
        }

        $notification = array(
            'message' => 'Outcome berhasil ditambahkan',
            'alert-type' => 'success'
        );
        return redirect()->route('outcome.index')->with($notification);
    }

    public function edit($id)
    {
        $ikkMaster = IkkMaster::findOrFail($id);
        $matters = Matter::all();
        $agencies = Agency::orderBy('name')->get();
        $assignedAgencyId = $ikkMaster->agencies()->first()?->id;
        return view('outcome.edit', compact('ikkMaster', 'matters', 'agencies', 'assignedAgencyId'));
    }

    public function update(Request $request, string $id)
    {
        $outcome = IkkMaster::findOrFail($id);

        $data = [
            'matter_id' => $request->matter_id,
            'urutan' => $request->urutan,
            'ikk_outcome' => $request->ikk_outcome,
            'calculation_type' => $request->calculation_type,
            'definisi_pembilang' => null,
            'definisi_penyebut' => null,
            'calculation_meta' => null,
        ];

        if ($request->calculation_type === 'formula' || $request->calculation_type === 'deviasi') {
            $data['definisi_pembilang'] = $request->definisi_pembilang;
            $data['definisi_penyebut'] = $request->definisi_penyebut;
        } elseif ($request->calculation_type === 'checklist') {
            $data['calculation_meta'] = json_encode(['questions' => $request->calculation_meta['questions']]);
        }

        $outcome->update($data);

        if ($request->filled('agency_id')) {
            $outcome->agencies()->sync([$request->agency_id]);
        } else {
            $outcome->agencies()->detach();
        }

        $notification = array(
            'message' => 'Outcome berhasil diperbarui',
            'alert-type' => 'success'
        );
        return redirect()->route('outcome.index')->with($notification);
    }

    public function destroy($id)
    {
        IkkMaster::find($id)->delete();

        $notification = array(
            'message' => 'Outcome berhasil dihapus',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
}
