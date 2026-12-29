<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_perangkat_daerah',
    'kode_rekening_belanja',
])]
class KodeRekening extends Model
{
    /**
     * Nama tabel data kode rekening.
     *
     * @var string
     */
    protected $table = 'kode_rekening';
}
