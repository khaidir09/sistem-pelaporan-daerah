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

        $schemes = SystemSetting::where('key', 'like', 'report_scheme_%')
            ->get()
            ->mapWithKeys(fn($s) => [(int) str_replace('report_scheme_', '', $s->key) => $s->value])
            ->sortKeys();

        return view('system_setting', compact('setting', 'schemes'));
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
}
