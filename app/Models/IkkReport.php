<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IkkReport extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    const PERIODS = ['annual', 'TW1', 'TW2', 'TW3', 'TW4'];

    protected $casts = [
        'nilai_pembilang'   => 'float',
        'nilai_penyebut'    => 'float',
        'capaian'           => 'float',
        'capaian_evaluasi'  => 'float',
        'evaluasi_timda_updated_at' => 'datetime',
    ];

    public function hasEvaluasiTimda(): bool
    {
        return filled($this->hasil_evaluasi_timda) || filled($this->catatan_evaluasi_timda);
    }

    public function ikkMaster()
    {
        return $this->belongsTo(IkkMaster::class, 'ikk_master_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
