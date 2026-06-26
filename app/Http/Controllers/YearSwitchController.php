<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\Request;

class YearSwitchController extends Controller
{
    public function switch(Request $request)
    {
        $request->validate(['year' => 'required|integer|min:2000|max:2100']);

        $setting = SystemSetting::where('key', 'available_years')->first();
        $availableYears = $setting ? (json_decode($setting->value, true) ?? []) : [];

        if (!empty($availableYears) && !in_array((int) $request->year, $availableYears)) {
            $notification = ['message' => 'Tahun tidak tersedia', 'alert-type' => 'error'];
            return redirect()->back()->with($notification);
        }

        session(['selected_year' => (int) $request->year]);
        return redirect()->back();
    }
}
