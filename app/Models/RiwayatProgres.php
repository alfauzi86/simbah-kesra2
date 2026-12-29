<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'proposal_id',
    'user_id',
    'nama_pengguna',
    'tahap',
    'tahap_sebelumnya',
    'tanggal',
])]
class RiwayatProgres extends Model
{
    /**
     * Nama tabel riwayat progres.
     *
     * @var string
     */
    protected $table = 'riwayat_progres';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * Proposal yang memiliki riwayat progres ini.
     *
     * @return BelongsTo<Proposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    /**
     * Pengguna yang membuat perubahan progres.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
