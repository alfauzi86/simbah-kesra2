<?php

namespace App\Rules;

use App\Models\Proposal;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NomorSktUnik implements ValidationRule
{
    /**
     * Pastikan nomor SKT/IJOP belum terdaftar pada proposal lain.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nomor = Proposal::normalisasiNomor((string) $value);

        if ($nomor === '') {
            return;
        }

        $proposal = Proposal::query()
            ->where('nomor_skt_ijop', $nomor)
            ->first();

        if ($proposal !== null) {
            $fail("Nomor SKT/IJOP sudah terdaftar dengan '{$proposal->nama_lembaga}'.");
        }
    }
}
