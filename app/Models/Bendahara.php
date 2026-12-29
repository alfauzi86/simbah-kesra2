<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama',
    'nip',
])]
class Bendahara extends Model
{
    /**
     * Nama tabel data bendahara pengeluaran pembantu.
     *
     * @var string
     */
    protected $table = 'bendahara_pengeluaran_pembantu';
}
