<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShareSelectedYear
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $setting = SystemSetting::where('key', 'available_years')->first();
            $availableYears = $setting ? (json_decode($setting->value, true) ?? []) : [];

            $sessionYear = (int) session('selected_year', date('Y'));

            if (!empty($availableYears) && !in_array($sessionYear, $availableYears)) {
                $sessionYear = (int) max($availableYears);
                session(['selected_year' => $sessionYear]);
            }

            view()->share('selectedYear', $sessionYear);
            view()->share('availableYears', $availableYears);
        }

        return $next($request);
    }
}
