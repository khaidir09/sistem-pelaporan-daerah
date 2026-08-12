<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\SpmMaster;
use Illuminate\Http\Request;

class SpmMasterController extends Controller
{
    public function index()
    {
        $spmMasters = SpmMaster::with('agency')
            ->withCount('spmReports')
            ->orderBy('agency_id')
            ->orderBy('jenis_pelayanan')
            ->orderBy('urutan')
            ->get();

        return view('spm_master.index', compact('spmMasters'));
    }

    public function create()
    {
        $agencies = Agency::orderBy('name')->get();
        return view('spm_master.create', compact('agencies'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'agency_id' => 'required|exists:agencies,id',
            'jenis_pelayanan' => 'required|string|max:255',
            'urutan' => 'required|integer|min:1',
            'nama_indikator' => 'required|string',
        ]);

        SpmMaster::create($data);

        $notification = array(
            'message' => 'Indikator SPM berhasil ditambahkan',
            'alert-type' => 'success'
        );
        return redirect()->route('spm-master.index')->with($notification);
    }

    public function edit($id)
    {
        $spmMaster = SpmMaster::withCount('spmReports')->findOrFail($id);
        $agencies = Agency::orderBy('name')->get();
        return view('spm_master.edit', compact('spmMaster', 'agencies'));
    }

    public function update(Request $request, string $id)
    {
        $spmMaster = SpmMaster::findOrFail($id);

        $data = $request->validate([
            'agency_id' => 'required|exists:agencies,id',
            'jenis_pelayanan' => 'required|string|max:255',
            'urutan' => 'required|integer|min:1',
            'nama_indikator' => 'required|string',
        ]);

        // Memindahkan indikator ke SKPD lain akan membuat data yang sudah masuk menggantung
        // pada SKPD yang tidak lagi mengampu, sehingga diblokir selama masih ada laporan.
        if ((int) $data['agency_id'] !== (int) $spmMaster->agency_id && $spmMaster->spmReports()->exists()) {
            $notification = array(
                'message' => 'SKPD pengampu tidak dapat diubah karena indikator ini sudah memiliki data laporan. Hapus data terkait terlebih dahulu.',
                'alert-type' => 'error'
            );
            return redirect()->back()->with($notification);
        }

        $spmMaster->update($data);

        $notification = array(
            'message' => 'Indikator SPM berhasil diperbarui',
            'alert-type' => 'success'
        );
        return redirect()->route('spm-master.index')->with($notification);
    }

    public function destroy($id)
    {
        $spmMaster = SpmMaster::findOrFail($id);

        if ($spmMaster->spmReports()->exists()) {
            $notification = array(
                'message' => 'Indikator tidak dapat dihapus karena sudah memiliki data laporan. Hapus data terkait terlebih dahulu.',
                'alert-type' => 'error'
            );
            return redirect()->back()->with($notification);
        }

        $spmMaster->delete();

        $notification = array(
            'message' => 'Indikator SPM berhasil dihapus',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
}
