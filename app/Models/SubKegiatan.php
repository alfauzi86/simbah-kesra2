<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode',
    'nama',
])]
class SubKegiatan extends Model
{
    /**
     * Nama tabel daftar sub kegiatan.
     *
     * @var string
     */
    protected $table = 'sub_kegiatan';
}
