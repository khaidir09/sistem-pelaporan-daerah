<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index()
    {
        $setting = SystemSetting::where('key', 'report_lock_status')->first();
        $spmSetting = SystemSetting::where('key', 'spm_lock_status')->first();
        $lkpjSetting = SystemSetting::where('key', 'lkpj_lock_status')->first();

        $schemes = SystemSetting::where('key', 'like', 'report_scheme_%')
            ->get()
            ->mapWithKeys(fn($s) => [(int) str_replace('report_scheme_', '', $s->key) => $s->value])
            ->sortKeys();

        $yearsSetting = SystemSetting::where('key', 'available_years')->first();
        $activeYearsSetting = SystemSetting::where('key', 'active_years')->first();
        $availableYears = $yearsSetting ? (json_decode($yearsSetting->value, true) ?? []) : [];
        $activeYears = $activeYearsSetting ? (json_decode($activeYearsSetting->value, true) ?? []) : [];
        sort($availableYears);

        return view('system_setting', compact('setting', 'spmSetting', 'lkpjSetting', 'schemes', 'availableYears', 'activeYears'));
    }

    public function update(Request $request)
    {
        $setting = SystemSetting::where('key', 'report_lock_status')->first();
        if ($setting) {
            $setting->update(['value' => $request->status]);
        } else {
            SystemSetting::create(['key' => 'report_lock_status', 'value' => $request->status]);
        }

        $notification = ['message' => 'Pengaturan berhasil diperbarui', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function updateSpmLock(Request $request)
    {
        return $this->updateLock('spm_lock_status', $request->status, 'SPM');
    }

    public function updateLkpjLock(Request $request)
    {
        return $this->updateLock('lkpj_lock_status', $request->status, 'LKPJ');
    }

    private function updateLock(string $key, ?string $status, string $label)
    {
        SystemSetting::updateOrCreate(
            ['key' => $key],
            ['value' => $status === 'Locked' ? 'Locked' : 'Unlocked']
        );

        $notification = ['message' => 'Pengaturan kunci ' . $label . ' berhasil diperbarui', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function updateScheme(Request $request)
    {
        $request->validate([
            'year'   => 'required|integer|min:2020|max:2100',
            'scheme' => 'required|in:annual,quarterly',
        ]);

        SystemSetting::updateOrCreate(
            ['key' => 'report_scheme_' . $request->year],
            ['value' => $request->scheme]
        );

        $notification = ['message' => 'Skema pelaporan tahun ' . $request->year . ' berhasil diperbarui', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function addYear(Request $request)
    {
        $request->validate([
            'year'   => 'required|integer|min:2020|max:2100',
            'active' => 'sometimes|boolean',
        ]);

        $year = (int) $request->year;

        $yearsSetting = SystemSetting::where('key', 'available_years')->first();
        $years = $yearsSetting ? (json_decode($yearsSetting->value, true) ?? []) : [];

        if (!in_array($year, $years)) {
            $years[] = $year;
            sort($years);
            SystemSetting::updateOrCreate(['key' => 'available_years'], ['value' => json_encode($years)]);
        }

        if ($request->boolean('active')) {
            $activeSetting = SystemSetting::where('key', 'active_years')->first();
            $activeYears = $activeSetting ? (json_decode($activeSetting->value, true) ?? []) : [];
            if (!in_array($year, $activeYears)) {
                $activeYears[] = $year;
                sort($activeYears);
                SystemSetting::updateOrCreate(['key' => 'active_years'], ['value' => json_encode($activeYears)]);
            }
        }

        $notification = ['message' => 'Tahun ' . $year . ' berhasil ditambahkan', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function removeYear(int $year)
    {
        $yearsSetting = SystemSetting::where('key', 'available_years')->first();
        if ($yearsSetting) {
            $years = json_decode($yearsSetting->value, true) ?? [];
            $years = array_values(array_filter($years, fn($y) => $y !== $year));
            $yearsSetting->update(['value' => json_encode($years)]);
        }

        $activeSetting = SystemSetting::where('key', 'active_years')->first();
        if ($activeSetting) {
            $activeYears = json_decode($activeSetting->value, true) ?? [];
            $activeYears = array_values(array_filter($activeYears, fn($y) => $y !== $year));
            $activeSetting->update(['value' => json_encode($activeYears)]);
        }

        $notification = ['message' => 'Tahun ' . $year . ' berhasil dihapus dari konfigurasi', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function toggleYearActive(int $year)
    {
        $activeSetting = SystemSetting::where('key', 'active_years')->first();
        $activeYears = $activeSetting ? (json_decode($activeSetting->value, true) ?? []) : [];

        if (in_array($year, $activeYears)) {
            $activeYears = array_values(array_filter($activeYears, fn($y) => $y !== $year));
        } else {
            $activeYears[] = $year;
            sort($activeYears);
        }

        SystemSetting::updateOrCreate(['key' => 'active_years'], ['value' => json_encode($activeYears)]);

        $notification = ['message' => 'Status aktif tahun ' . $year . ' berhasil diubah', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }
}
