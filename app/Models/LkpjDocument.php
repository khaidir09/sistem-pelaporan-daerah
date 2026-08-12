<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LkpjDocument extends Model
{
    protected $guarded = [];

    public function agency()
    {
        return $this->belongsTo(Agency::class, 'agency_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
