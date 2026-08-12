<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agency extends Model
{
    protected $guarded = [];

    public function ikkMaster()
    {
        return $this->belongsToMany(IkkMaster::class, 'agency_ikk_master', 'agency_id', 'ikk_master_id');
    }

    public function matters()
    {
        return $this->belongsToMany(Matter::class, 'agency_matter', 'agency_id', 'matter_id');
    }

    public function spmMasters()
    {
        return $this->hasMany(SpmMaster::class, 'agency_id');
    }

    public function lkpjDocuments()
    {
        return $this->hasMany(LkpjDocument::class, 'agency_id');
    }
}
