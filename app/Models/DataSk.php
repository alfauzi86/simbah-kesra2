<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nomor_sk',
    'tanggal_sk',
    'tentang_sk',
])]
class DataSk extends Model
{
    /**
     * Nama tabel data SK.
     *
     * @var string
     */
    protected $table = 'data_sk';

    /**
     * Atribut yang dikonversi ke tipe data tertentu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
        ];
    }
}
