<?php

namespace Database\Seeders;

use App\Models\IkkReport;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class InitialPeriodSchemeSeeder extends Seeder
{
    public function run(): void
    {
        IkkReport::withTrashed()->where('year', 2025)->whereNull('period')->update(['period' => 'annual']);

        $schemes = [
            'report_scheme_2025' => 'annual',
            'report_scheme_2026' => 'quarterly',
        ];

        foreach ($schemes as $key => $value) {
            SystemSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
