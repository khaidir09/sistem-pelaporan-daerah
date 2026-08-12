<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Agency;
use App\Models\Matter;
use App\Models\IkkMaster;
use App\Models\IkkReport;
use App\Models\LkpjDocument;
use App\Models\ReportHistory;
use App\Models\SpmMaster;
use App\Models\SpmReport;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();

        $selectedYear = (int) session('selected_year', date('Y'));

        $jumlahSkpd = Agency::all()->count();
        $jumlahUrusan = Matter::all()->count();
        $dibuat = IkkReport::where('year', $selectedYear)
            ->count();
        $disetujui = IkkReport::where('year', $selectedYear)
            ->where('status', 'Disetujui')
            ->count();
        $revisi = IkkReport::where('year', $selectedYear)
            ->where('status', 'Revisi')
            ->count();
        $menunggu = IkkReport::where('year', $selectedYear)
            ->whereIn('status', ['Dikirim', 'Dikirim Ulang'])
            ->count();

        $laporanDibuat = IkkReport::where('user_id', $user->id)
            ->where('year', $selectedYear)
            ->count();

        $laporanDisetujui = IkkReport::where('user_id', $user->id)
            ->where('year', $selectedYear)
            ->where('status', 'Disetujui')
            ->count();

        $laporanRevisi = IkkReport::where('user_id', $user->id)
            ->where('year', $selectedYear)
            ->where('status', 'Revisi')
            ->count();

        $laporanMenunggu = IkkReport::where('user_id', $user->id)
            ->where('year', $selectedYear)
            ->where('status', 'Dikirim')
            ->count();

        $perluValidasi = IkkReport::where('year', $selectedYear)->where('status', 'Dikirim')->count();
        $sudahValidasi = IkkReport::where('year', $selectedYear)->where('status', 'Disetujui')->count();
        $dimintaPerbaikan = IkkReport::where('year', $selectedYear)->where('status', 'Revisi')->count();
        $kirimUlang = IkkReport::where('year', $selectedYear)->where('status', 'Dikirim Ulang')->count();

        $data = IkkReport::where('year', $selectedYear)->whereIn('status', ['Dikirim', 'Dikirim Ulang'])->latest()->get();

        if ($user->hasRole('Super Admin')) {
            [$spmLengkap, $totalPengampuSpm] = $this->kelengkapanSpm($selectedYear);

            $lkpjLengkap = LkpjDocument::where('year', $selectedYear)
                ->whereNotNull('file_lkpj')
                ->whereNotNull('file_rekomendasi')
                ->count();

            return view('admin.index', compact('jumlahUrusan', 'jumlahSkpd', 'dibuat', 'disetujui', 'revisi', 'menunggu', 'data', 'spmLengkap', 'totalPengampuSpm', 'lkpjLengkap'));
        } elseif ($user->hasRole('User')) {
            // Menghitung total urusan IKK yang menjadi tanggung jawab agensi pengguna
            $totalUrusan = Matter::whereHas('agencies', function ($query) use ($user) {
                $query->where('agencies.id', $user->agency_id);
            })->count();

            $totalIndikator = IkkMaster::with('agencies')
                ->whereHas('agencies', function ($query) use ($user) {
                    $query->where('agency_id', $user->agency_id);
                })->count();

            $reportLockStatus = SystemSetting::where('key', 'report_lock_status')->first();

            $skpdHistoryReport = ReportHistory::whereHas('ikkReport', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->latest()->take(5)->get();

            $currentYear = $selectedYear;
            $schemeSetting = SystemSetting::where('key', 'report_scheme_' . $currentYear)->first();
            $currentScheme = $schemeSetting ? $schemeSetting->value : 'annual';

            $quarterlyProgress = collect();
            if ($currentScheme === 'quarterly') {
                $ikkList = IkkMaster::whereHas('agencies', fn($q) => $q->where('agency_id', $user->agency_id))->get();
                $existingReports = IkkReport::where('user_id', $user->id)
                    ->where('year', $currentYear)
                    ->get()
                    ->groupBy('ikk_master_id');

                $quarterlyProgress = $ikkList->map(function ($ikk) use ($existingReports) {
                    $reports = $existingReports->get($ikk->id, collect())->keyBy('period');
                    return [
                        'ikk'     => $ikk,
                        'periods' => [
                            'TW1'    => $reports->get('TW1'),
                            'TW2'    => $reports->get('TW2'),
                            'TW3'    => $reports->get('TW3'),
                            'TW4'    => $reports->get('TW4'),
                            'annual' => $reports->get('annual'),
                        ],
                    ];
                });
            }

            return view('user.index', compact('user', 'totalUrusan', 'totalIndikator', 'laporanDibuat', 'laporanDisetujui', 'laporanRevisi', 'laporanMenunggu', 'reportLockStatus', 'skpdHistoryReport', 'currentScheme', 'currentYear', 'quarterlyProgress'));
        } elseif ($user->hasRole('APIP')) {
            return view('pengawas.index', compact('perluValidasi', 'sudahValidasi', 'dimintaPerbaikan', 'kirimUlang', 'data'));
        } else {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Anda tidak memiliki akses ke dashboard.');
        }
    }

    /**
     * SKPD dihitung lengkap bila seluruh indikatornya terisi pada seluruh periode.
     *
     * @return array{0: int, 1: int} jumlah SKPD lengkap dan jumlah SKPD pengampu
     */
    private function kelengkapanSpm(int $year): array
    {
        $targetPerAgency = SpmMaster::selectRaw('agency_id, COUNT(*) as jumlah')
            ->groupBy('agency_id')
            ->pluck('jumlah', 'agency_id');

        $terisiPerAgency = SpmReport::where('year', $year)
            ->selectRaw('agency_id, COUNT(*) as jumlah')
            ->groupBy('agency_id')
            ->pluck('jumlah', 'agency_id');

        $jumlahPeriode = count(SpmReport::PERIODS);

        $lengkap = $targetPerAgency->filter(
            fn($jumlahIndikator, $agencyId) => ($terisiPerAgency[$agencyId] ?? 0) >= $jumlahIndikator * $jumlahPeriode
        )->count();

        return [$lengkap, $targetPerAgency->count()];
    }
}
