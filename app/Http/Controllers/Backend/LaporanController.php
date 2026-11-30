<?php

namespace App\Http\Controllers\Backend;

use App\Models\IkkMaster;
use App\Models\IkkReport;
use Illuminate\Http\Request;
use App\Models\ReportHistory;
use App\Models\SystemSetting;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private function getReportScheme(int $year): string
    {
        $setting = SystemSetting::where('key', 'report_scheme_' . $year)->first();
        return $setting ? $setting->value : 'annual';
    }

    public function index()
    {
        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));
        $scheme = $this->getReportScheme($year);

        if ($user->hasRole('User')) {
            $ikkMaster = IkkMaster::with([
                'agencies',
                'ikkReports' => fn($q) => $q->where('user_id', $user->id)->where('year', $year),
            ])
                ->whereHas('agencies', fn($q) => $q->where('agency_id', $user->agency_id))
                ->get();
        } else {
            $ikkMaster = IkkMaster::with([
                'matter.agencies',
                'ikkReports' => fn($q) => $q->where('year', $year),
            ])->get();
        }

        return view('report.index', compact('ikkMaster', 'scheme', 'year'));
    }

    public function create($id)
    {
        $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();
        if ($reportLockStatus && $reportLockStatus->value == 'Locked') {
            $notification = ['message' => 'Akses laporan sedang dikunci', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $year = (int) session('selected_year', date('Y'));

        $activeYearsSetting = SystemSetting::where('key', 'active_years')->first();
        $activeYears = $activeYearsSetting ? (json_decode($activeYearsSetting->value, true) ?? []) : [];
        if (!empty($activeYears) && !in_array($year, $activeYears)) {
            $notification = ['message' => 'Pengisian laporan untuk tahun ' . $year . ' tidak dibuka', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $item = IkkMaster::findOrFail($id);
        $scheme = $this->getReportScheme($year);
        $user = Auth::user();

        $activePeriod = request('period', 'annual');
        if (!in_array($activePeriod, IkkReport::PERIODS)) {
            $activePeriod = 'annual';
        }

        $existingReports = [];
        if ($scheme === 'quarterly') {
            $existingReports = IkkReport::where('ikk_master_id', $item->id)
                ->where('user_id', $user->id)
                ->where('year', $year)
                ->get()
                ->keyBy('period');
        }

        return view('report.create', compact('item', 'scheme', 'activePeriod', 'existingReports', 'year'));
    }

    public function store(Request $request)
    {
        $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();
        if ($reportLockStatus && $reportLockStatus->value == 'Locked') {
            $notification = ['message' => 'Akses laporan sedang dikunci', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));

        $activeYearsSetting = SystemSetting::where('key', 'active_years')->first();
        $activeYears = $activeYearsSetting ? (json_decode($activeYearsSetting->value, true) ?? []) : [];
        if (!empty($activeYears) && !in_array($year, $activeYears)) {
            $notification = ['message' => 'Pengisian laporan untuk tahun ' . $year . ' tidak dibuka', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $request->validate([
            'file' => config('upload.rules.required'),
        ]);

        $item = IkkMaster::findOrFail($request->ikk_master_id);
        $scheme = $this->getReportScheme($year);

        $period = $request->input('period', 'annual');
        if (!in_array($period, IkkReport::PERIODS)) {
            $period = 'annual';
        }
        if ($scheme === 'annual') {
            $period = 'annual';
        }

        $duplicate = IkkReport::where('ikk_master_id', $item->id)
            ->where('user_id', $user->id)
            ->where('year', $year)
            ->where('period', $period)
            ->exists();

        if ($duplicate) {
            $notification = ['message' => 'Laporan untuk periode ini sudah ada', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        [$capaian, $nilaiPembilang, $nilaiPenyebut, $checklistAnswers] = $this->calculateCapaian($request, $item);

        DB::transaction(function () use ($request, $user, $item, $year, $period, $capaian, $nilaiPembilang, $nilaiPenyebut, $checklistAnswers) {
            $this->purgeTrashedReports($item->id, $user->id, $year, $period);

            $report = IkkReport::create([
                'ikk_master_id' => $item->id,
                'user_id'       => $user->id,
                'ikk_output'    => $request->ikk_output,
                'year'          => $year,
                'period'        => $period,
                'nilai_pembilang' => $nilaiPembilang,
                'nilai_penyebut'  => $nilaiPenyebut,
                'capaian'         => $capaian,
                'status'          => 'Dikirim',
                'input_data'      => $item->calculation_type === 'checklist' ? json_encode($checklistAnswers) : null,
            ]);

            $fileName = null;
            if ($request->hasFile('file')) {
                $fileName = $this->reportFileName($item, $user->agency->name, $year, $period, $request->file('file')->getClientOriginalExtension());
                $report->update(['file' => $fileName]);
            }

            $this->createHistory($report, $user->id, 'Dikirim', null, $nilaiPembilang, $nilaiPenyebut, $capaian, $checklistAnswers, $item, $request->ikk_output);

            // Berkas dipindahkan sebagai langkah terakhir: penyimpanan DB yang gagal tidak
            // meninggalkan berkas yatim, dan move() yang gagal ikut membatalkan transaksi.
            if ($fileName) {
                $request->file('file')->move(public_path('upload/laporan'), $fileName);
            }
        });

        $notification = ['message' => 'Laporan IKK berhasil ditambahkan', 'alert-type' => 'success'];
        return redirect()->route('laporan.index')->with($notification);
    }

    public function edit($id)
    {
        $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();
        $report = IkkReport::findOrFail($id);
        $this->authorizeReportOwner($report);
        $year = (int) $report->year;
        $scheme = $this->getReportScheme($year);

        $existingReports = [];
        if ($scheme === 'quarterly') {
            $existingReports = IkkReport::where('ikk_master_id', $report->ikk_master_id)
                ->where('user_id', $report->user_id)
                ->where('year', $year)
                ->get()
                ->keyBy('period');
        }

        return view('report.edit', compact('report', 'reportLockStatus', 'scheme', 'existingReports', 'year'));
    }

    public function update(Request $request, string $id)
    {
        $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();
        if ($reportLockStatus && $reportLockStatus->value == 'Locked') {
            $notification = ['message' => 'Akses laporan sedang dikunci', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $report = IkkReport::findOrFail($id);
        $this->authorizeReportOwner($report);

        $request->validate([
            'file' => config('upload.rules.optional'),
        ]);

        $user = Auth::user();
        $year = (int) $report->year;
        $item = $report->ikkMaster;
        $oldFile = $report->file;

        [$capaian, $nilaiPembilang, $nilaiPenyebut, $checklistAnswers] = $this->calculateCapaian($request, $item);

        DB::transaction(function () use ($request, $report, $user, $year, $item, $capaian, $nilaiPembilang, $nilaiPenyebut, $checklistAnswers) {
            $report->update([
                'ikk_output'      => $request->ikk_output,
                'nilai_pembilang' => $nilaiPembilang,
                'nilai_penyebut'  => $nilaiPenyebut,
                'capaian'         => $capaian,
                'input_data'      => $item->calculation_type === 'checklist' ? json_encode($checklistAnswers) : null,
                'status'          => 'Dikirim Ulang',
            ]);

            $fileName = null;
            if ($request->hasFile('file')) {
                $fileName = $this->reportFileName($item, $report->user->agency->name, $year, $report->period, $request->file('file')->getClientOriginalExtension());

                // touch() alih-alih update(): nama berkas pengganti biasanya sama persis dengan
                // yang lama, sehingga update() tidak menyimpan apa pun bila data lain juga tidak
                // berubah. updated_at harus tetap maju karena dipakai file_url sebagai penanda
                // versi; tanpanya browser terus menyajikan berkas lama dari cache.
                $report->file = $fileName;
                $report->touch();
            }

            $this->createHistory($report, $user->id, 'Dikirim Ulang', null, $nilaiPembilang, $nilaiPenyebut, $capaian, $checklistAnswers, $item, $request->ikk_output);

            // Dipindahkan terakhir karena nama berkas pengganti biasanya sama dengan yang lama:
            // menimpanya sebelum DB tersimpan akan merusak data dukung lama bila transaksi gagal.
            if ($fileName) {
                $request->file('file')->move(public_path('upload/laporan'), $fileName);
            }
        });

        // Berkas lama baru dihapus setelah transaksi berhasil, agar kegagalan penyimpanan
        // tidak membuat laporan kehilangan data dukungnya.
        if ($oldFile && $oldFile !== $report->file) {
            $this->deleteReportFile($oldFile);
        }

        $notification = ['message' => 'Laporan IKK berhasil diperbarui', 'alert-type' => 'success'];
        return redirect()->route('laporan.index')->with($notification);
    }

    /**
     * Isian evaluasi TIMDA sengaja tidak tunduk pada report_lock_status maupun
     * active_years: penguncian ditujukan bagi pengisian laporan oleh SKPD,
     * sedangkan evaluasi TIMDA justru dikerjakan setelah pelaporan ditutup.
     */
    public function updateTimda(Request $request, string $id)
    {
        abort_unless(Auth::user()->hasRole('Super Admin'), 403);

        $request->validate([
            'hasil_evaluasi_timda'   => ['nullable', 'string', 'max:5000'],
            'catatan_evaluasi_timda' => ['nullable', 'string', 'max:5000'],
        ]);

        $report = IkkReport::findOrFail($id);

        $hasil = trim((string) $request->input('hasil_evaluasi_timda')) ?: null;
        $catatan = trim((string) $request->input('catatan_evaluasi_timda')) ?: null;
        $terisi = $hasil !== null || $catatan !== null;

        $report->update([
            'hasil_evaluasi_timda'      => $hasil,
            'catatan_evaluasi_timda'    => $catatan,
            'evaluasi_timda_updated_at' => $terisi ? now() : null,
        ]);

        $notification = [
            'message' => $terisi ? 'Evaluasi TIMDA berhasil disimpan' : 'Evaluasi TIMDA berhasil dikosongkan',
            'alert-type' => 'success',
        ];
        return redirect()->back()->with($notification);
    }

    public function history()
    {
        $user = Auth::user();
        if ($user->hasRole('APIP')) {
            $historyReport = ReportHistory::where('user_id', $user->id)->latest()->get();
        } else {
            $historyReport = ReportHistory::with('ikkReport')->whereIn('status', ['Disetujui', 'Revisi'])->latest()->get();
        }
        return view('report.history', compact('historyReport'));
    }

    public function destroy($id)
    {
        $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();
        if ($reportLockStatus && $reportLockStatus->value == 'Locked') {
            $notification = ['message' => 'Akses laporan sedang dikunci', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $report = IkkReport::findOrFail($id);
        $this->authorizeReportOwner($report);

        // Penghapusan permanen: unique index ikk_reports_unique_period tidak mengabaikan baris
        // soft-deleted, sehingga menyisakan baris terhapus akan menghalangi SKPD mengisi ulang
        // periode yang sama.
        $file = $report->file;
        DB::transaction(function () use ($report) {
            ReportHistory::where('ikk_report_id', $report->id)->delete();
            $report->forceDelete();
        });
        $this->deleteReportFile($file);

        $notification = ['message' => 'Laporan IKK berhasil dihapus', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    /**
     * Laporan hanya boleh diubah atau dihapus oleh SKPD pemiliknya atau Super Admin;
     * APIP mereviu lewat LaporanPengawasController, bukan lewat jalur ini.
     */
    private function authorizeReportOwner(IkkReport $report): void
    {
        $user = Auth::user();

        abort_unless((int) $report->user_id === (int) $user->id || $user->hasRole('Super Admin'), 403);
    }

    /**
     * Membersihkan baris yang masih ter-soft-delete dari sebelum penghapusan permanen
     * diberlakukan; tanpa ini baris tersebut tetap menahan unique index
     * ikk_reports_unique_period dan membuat SKPD gagal mengisi ulang periode yang
     * laporannya pernah dihapus.
     */
    private function purgeTrashedReports(int $ikkMasterId, int $userId, int $year, string $period): void
    {
        $trashed = IkkReport::onlyTrashed()
            ->where('ikk_master_id', $ikkMasterId)
            ->where('user_id', $userId)
            ->where('year', $year)
            ->where('period', $period)
            ->get();

        foreach ($trashed as $report) {
            $file = $report->file;
            ReportHistory::where('ikk_report_id', $report->id)->delete();
            $report->forceDelete();
            $this->deleteReportFile($file);
        }
    }

    private function reportFileName(IkkMaster $item, string $agencyName, int $year, string $period, string $extension): string
    {
        $periodSuffix = $period !== 'annual' ? '_' . strtolower($period) : '';

        return $item->matter->category_id . '.' . $item->matter->kode_urusan . '.' . $item->urutan . '_' . Str::slug($agencyName) . '_' . $year . $periodSuffix . '.' . strtolower($extension);
    }

    private function deleteReportFile(?string $file): void
    {
        if ($file && file_exists(public_path('upload/laporan/' . $file))) {
            unlink(public_path('upload/laporan/' . $file));
        }
    }

    private function calculateCapaian(Request $request, IkkMaster $item): array
    {
        $capaian = 0;
        $nilaiPembilang = null;
        $nilaiPenyebut = null;
        $checklistAnswers = null;

        switch ($item->calculation_type) {
            case 'formula':
                $nilaiPembilang = $request->nilai_pembilang;
                $nilaiPenyebut = $request->nilai_penyebut;
                $capaian = $nilaiPenyebut != 0 ? ($nilaiPembilang / $nilaiPenyebut) * 100 : 0;
                break;
            case 'deviasi':
                $nilaiPembilang = $request->nilai_pembilang;
                $nilaiPenyebut = $request->nilai_penyebut;
                $capaian = $nilaiPenyebut != 0 ? ($nilaiPembilang / $nilaiPenyebut - 1) * 100 : 0;
                break;
            case 'checklist':
                $checklistAnswers = $request->checklist;
                $yesCount = count(array_filter($checklistAnswers, fn($val) => $val == 1));
                $capaian = $yesCount;
                break;
            case 'direct_input':
                $capaian = $request->capaian;
                break;
        }

        return [$capaian, $nilaiPembilang, $nilaiPenyebut, $checklistAnswers];
    }

    private function createHistory(IkkReport $report, int $userId, string $status, ?string $keterangan, $nilaiPembilang, $nilaiPenyebut, $capaian, $checklistAnswers, IkkMaster $item, string $ikkOutput): void
    {
        $dataSnapshot = $report->toArray();
        $dataSnapshot['ikk_output'] = $ikkOutput;
        $dataSnapshot['nilai_pembilang'] = $nilaiPembilang;
        $dataSnapshot['nilai_penyebut'] = $nilaiPenyebut;
        $dataSnapshot['capaian'] = $capaian;
        $dataSnapshot['input_data'] = $item->calculation_type === 'checklist' ? json_encode($checklistAnswers) : null;

        ReportHistory::create([
            'ikk_report_id' => $report->id,
            'user_id'       => $userId,
            'status'        => $status,
            'keterangan'    => $keterangan,
            'data_snapshot' => json_encode($dataSnapshot),
        ]);
    }
}
