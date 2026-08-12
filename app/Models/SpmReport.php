<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpmReport extends Model
{
    protected $guarded = [];

    const PERIODS = ['annual', 'TW1', 'TW2', 'TW3', 'TW4'];

    protected $casts = [
        'target'     => 'float',
        'capaian'    => 'float',
        'persentase' => 'float',
    ];

    public function spmMaster()
    {
        return $this->belongsTo(SpmMaster::class, 'spm_master_id');
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class, 'agency_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
