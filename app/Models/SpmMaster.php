<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpmMaster extends Model
{
    protected $guarded = [];

    public function agency()
    {
        return $this->belongsTo(Agency::class, 'agency_id');
    }

    public function spmReports()
    {
        return $this->hasMany(SpmReport::class, 'spm_master_id');
    }
}
