<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\IkkMaster;
use App\Models\Matter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SkpdController extends Controller
{
    public function index()
    {
        $agencies = Agency::latest()->get();
        return view('skpd.index', compact('agencies'));
    }

    public function create()
    {
        return view('skpd.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Agency::create([
            'name' => $request->name,
        ]);

        $notification = array(
            'message' => 'SKPD berhasil ditambahkan',
            'alert-type' => 'success'
        );
        return redirect()->route('skpd.index')->with($notification);
    }

    public function edit($id)
    {
        $agency = Agency::with('matters', 'ikkMaster')->findOrFail($id);
        $matters = Matter::orderBy('name')->get();
        $assignedMatterIds = $agency->matters->pluck('id')->toArray();
        return view('skpd.edit', compact('agency', 'matters', 'assignedMatterIds'));
    }

    public function update(Request $request, string $id)
    {
        $agency = Agency::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $newMatterIds = $request->input('matter_ids', []);
        $currentMatterIds = $agency->matters()->pluck('matters.id')->toArray();
        $removedMatterIds = array_diff($currentMatterIds, $newMatterIds);

        if (!empty($removedMatterIds)) {
            $blockedIkk = IkkMaster::whereIn('matter_id', $removedMatterIds)
                ->whereHas('agencies', fn($q) => $q->where('agencies.id', $agency->id))
                ->whereHas('ikkReports')
                ->get();

            if ($blockedIkk->isNotEmpty()) {
                $ikkNames = $blockedIkk->map(fn($ikk) => '"' . $ikk->ikk_outcome . '"')->join(', ');
                $notification = [
                    'message' => 'Urusan tidak dapat dilepas karena IKK berikut sudah memiliki laporan: ' . $ikkNames . '. Hapus laporan terkait terlebih dahulu.',
                    'alert-type' => 'error',
                ];
                return redirect()->back()->with($notification);
            }

            DB::transaction(function () use ($agency, $newMatterIds, $removedMatterIds) {
                $ikkToUnassign = IkkMaster::whereIn('matter_id', $removedMatterIds)->pluck('id');
                $agency->ikkMaster()->detach($ikkToUnassign);
                $agency->matters()->sync($newMatterIds);
            });
        } else {
            $agency->matters()->sync($newMatterIds);
        }

        $agency->update(['name' => $request->name]);

        $notification = array(
            'message' => 'SKPD berhasil diperbarui',
            'alert-type' => 'success'
        );
        return redirect()->route('skpd.index')->with($notification);
    }

    public function destroy($id)
    {
        Agency::find($id)->delete();

        $notification = array(
            'message' => 'SKPD berhasil dihapus',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
}