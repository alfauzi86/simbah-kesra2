<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama',
    'nip',
    'golongan_pangkat',
    'jabatan',
])]
class KepalaBagian extends Model
{
    /**
     * Nama tabel data kepala bagian.
     *
     * @var string
     */
    protected $table = 'kepala_bagian';
}
