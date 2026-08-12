<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\SpmMaster;
use App\Models\SpmReport;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SpmController extends Controller
{
    private const DISK = 'local';
    private const DIRECTORY = 'spm';

    public function index()
    {
        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));

        $spmMasters = SpmMaster::where('agency_id', $user->agency_id)
            ->with(['spmReports' => fn($q) => $q->where('year', $year)])
            ->orderBy('jenis_pelayanan')
            ->orderBy('urutan')
            ->get();

        return view('spm.index', compact('spmMasters', 'year'));
    }

    public function create($id)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        $year = (int) session('selected_year', date('Y'));

        if ($notification = $this->inactiveYearNotification($year)) {
            return redirect()->back()->with($notification);
        }

        $item = SpmMaster::findOrFail($id);
        $this->authorizeAgency($item->agency_id);

        $activePeriod = $this->normalizePeriod(request('period'));
        $existingReports = $this->existingReports($item->id, $year);

        return view('spm.create', compact('item', 'activePeriod', 'existingReports', 'year'));
    }

    public function store(Request $request)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));

        if ($notification = $this->inactiveYearNotification($year)) {
            return redirect()->back()->with($notification);
        }

        $request->validate([
            'spm_master_id' => 'required|exists:spm_masters,id',
            'target'        => 'required|numeric|min:0',
            'capaian'       => 'required|numeric|min:0',
            'persentase'    => 'nullable|numeric',
            'file'          => config('upload.rules.required'),
        ]);

        $item = SpmMaster::findOrFail($request->spm_master_id);
        $this->authorizeAgency($item->agency_id);

        $period = $this->normalizePeriod($request->input('period'));

        $duplicate = SpmReport::where('spm_master_id', $item->id)
            ->where('agency_id', $user->agency_id)
            ->where('year', $year)
            ->where('period', $period)
            ->exists();

        if ($duplicate) {
            $notification = ['message' => 'Data SPM untuk periode ini sudah ada', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        $path = $request->file('file')->storeAs(
            self::DIRECTORY,
            $this->fileName($item, $user->agency->name, $year, $period, $request->file('file')->getClientOriginalExtension()),
            self::DISK
        );

        SpmReport::create([
            'spm_master_id' => $item->id,
            'agency_id'     => $user->agency_id,
            'user_id'       => $user->id,
            'year'          => $year,
            'period'        => $period,
            'target'        => $request->target,
            'capaian'       => $request->capaian,
            'persentase'    => $this->resolvePersentase($request),
            'file'          => $path,
        ]);

        $notification = ['message' => 'Capaian SPM berhasil ditambahkan', 'alert-type' => 'success'];
        return redirect()->route('spm.index')->with($notification);
    }

    public function edit($id)
    {
        $report = SpmReport::with('spmMaster')->findOrFail($id);
        $this->authorizeAgency($report->agency_id);

        $item = $report->spmMaster;
        $year = (int) $report->year;
        $activePeriod = $report->period;
        $existingReports = $this->existingReports($item->id, $year);

        return view('spm.edit', compact('report', 'item', 'activePeriod', 'existingReports', 'year'));
    }

    public function update(Request $request, string $id)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        $report = SpmReport::with('spmMaster')->findOrFail($id);
        $this->authorizeAgency($report->agency_id);

        $year = (int) $report->year;

        if ($notification = $this->inactiveYearNotification($year)) {
            return redirect()->back()->with($notification);
        }

        $request->validate([
            'target'     => 'required|numeric|min:0',
            'capaian'    => 'required|numeric|min:0',
            'persentase' => 'nullable|numeric',
            'file'       => config('upload.rules.optional'),
        ]);

        $user = Auth::user();

        $report->update([
            'user_id'    => $user->id,
            'target'     => $request->target,
            'capaian'    => $request->capaian,
            'persentase' => $this->resolvePersentase($request),
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->storeAs(
                self::DIRECTORY,
                $this->fileName($report->spmMaster, $user->agency->name, $year, $report->period, $request->file('file')->getClientOriginalExtension()),
                self::DISK
            );

            if ($report->file && $report->file !== $path) {
                Storage::disk(self::DISK)->delete($report->file);
            }

            $report->update(['file' => $path]);
        }

        $notification = ['message' => 'Capaian SPM berhasil diperbarui', 'alert-type' => 'success'];
        return redirect()->route('spm.index')->with($notification);
    }

    public function destroy($id)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        $report = SpmReport::findOrFail($id);
        $this->authorizeAgency($report->agency_id);

        // Penghapusan permanen: unique index tidak mengabaikan baris soft-deleted, sehingga
        // menyisakan baris terhapus akan menghalangi SKPD mengisi ulang periode yang sama.
        DB::transaction(function () use ($report) {
            $file = $report->file;
            $report->delete();

            if ($file) {
                Storage::disk(self::DISK)->delete($file);
            }
        });

        $notification = ['message' => 'Capaian SPM berhasil dihapus', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function rekap()
    {
        $year = (int) session('selected_year', date('Y'));

        $spmMasters = SpmMaster::with(['agency', 'spmReports' => fn($q) => $q->where('year', $year)])
            ->orderBy('agency_id')
            ->orderBy('jenis_pelayanan')
            ->orderBy('urutan')
            ->get();

        return view('spm.rekap', compact('spmMasters', 'year'));
    }

    public function downloadFile($id)
    {
        $report = SpmReport::with(['spmMaster', 'agency'])->findOrFail($id);

        $user = Auth::user();
        abort_unless(
            $user->hasRole('Super Admin') || (int) $report->agency_id === (int) $user->agency_id,
            403
        );

        abort_unless($report->file && Storage::disk(self::DISK)->exists($report->file), 404);

        $periodLabel = $report->period === 'annual' ? 'Tahunan' : $report->period;
        $downloadName = 'Data Dukung SPM - ' . $report->agency->name . ' - ' . $report->year . ' ' . $periodLabel . '.pdf';

        return Storage::disk(self::DISK)->download($report->file, $downloadName);
    }

    private function fileName(SpmMaster $item, string $agencyName, int $year, string $period, string $extension): string
    {
        return 'spm_' . $item->id . '_' . Str::slug($agencyName) . '_' . $year . '_' . strtolower($period) . '.' . $extension;
    }

    private function resolvePersentase(Request $request): float
    {
        if ($request->filled('persentase')) {
            return (float) $request->persentase;
        }

        $target = (float) $request->target;

        return $target != 0 ? ((float) $request->capaian / $target) * 100 : 0;
    }

    private function normalizePeriod(?string $period): string
    {
        return in_array($period, SpmReport::PERIODS) ? $period : 'annual';
    }

    private function existingReports(int $spmMasterId, int $year)
    {
        return SpmReport::where('spm_master_id', $spmMasterId)
            ->where('agency_id', Auth::user()->agency_id)
            ->where('year', $year)
            ->get()
            ->keyBy('period');
    }

    private function authorizeAgency($agencyId): void
    {
        abort_if((int) $agencyId !== (int) Auth::user()->agency_id, 403);
    }

    private function lockNotification(): ?array
    {
        $setting = SystemSetting::where('key', 'spm_lock_status')->first();

        if ($setting && $setting->value == 'Locked') {
            return ['message' => 'Akses SPM sedang dikunci', 'alert-type' => 'error'];
        }

        return null;
    }

    private function inactiveYearNotification(int $year): ?array
    {
        $setting = SystemSetting::where('key', 'active_years')->first();
        $activeYears = $setting ? (json_decode($setting->value, true) ?? []) : [];

        if (!empty($activeYears) && !in_array($year, $activeYears)) {
            return ['message' => 'Pengisian laporan untuk tahun ' . $year . ' tidak dibuka', 'alert-type' => 'error'];
        }

        return null;
    }
}
