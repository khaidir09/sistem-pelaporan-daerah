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
        'reviu_at'          => 'datetime',
    ];

    /**
     * Nama berkas laporan bersifat deterministik, sehingga mengganti data dukung dengan
     * ekstensi yang sama menghasilkan URL yang persis sama dan browser menyajikan salinan
     * lama dari cache. Timestamp updated_at dipakai sebagai penanda versi agar setiap
     * penggantian berkas menghasilkan URL baru.
     */
    protected function fileUrl(): Attribute
    {
        return Attribute::get(function () {
            if (blank($this->file)) {
                return null;
            }

            $url = asset('upload/laporan/' . $this->file);

            return $this->updated_at ? $url . '?v=' . $this->updated_at->timestamp : $url;
        });
    }

    public function hasEvaluasiTimda(): bool
    {
        return filled($this->hasil_evaluasi_timda) || filled($this->catatan_evaluasi_timda);
    }

    public function hasReviuApip(): bool
    {
        return filled($this->reviu) && filled($this->reviu_at);
    }

    /**
     * Catatan reviu dianggap tertinggal bila SKPD sudah mengirim ulang laporan setelah
     * reviu terakhir: storeReviu tidak dipanggil lagi, sehingga reviu dan keterangan
     * masih berisi hasil reviu atas berkas versi sebelumnya.
     */
    public function reviuTertinggal(): bool
    {
        return $this->hasReviuApip() && $this->status === 'Dikirim Ulang';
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
