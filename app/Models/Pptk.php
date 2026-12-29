<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama',
    'nip',
])]
class Pptk extends Model
{
    /**
     * Nama tabel daftar PPTK.
     *
     * @var string
     */
    protected $table = 'pptk';
}
