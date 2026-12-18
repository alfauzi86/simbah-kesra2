<?php

namespace App\Http\Requests;

use App\Models\Lembaga;
use App\Support\AturanProposal;
use Illuminate\Foundation\Http\FormRequest;

class StoreProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan nilai masukan sebelum divalidasi dan disimpan.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(AturanProposal::normalisasi($this->all()));
    }

    /**
     * Aturan lembaga hanya diwajibkan bila SKT/IJOP belum terdaftar.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $nomor = Lembaga::normalisasiNomor((string) $this->input('nomor_skt_ijop', ''));
        $lembagaBaru = $nomor === '' || ! Lembaga::query()->whereKey($nomor)->exists();

        return AturanProposal::rules($lembagaBaru);
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return AturanProposal::messages();
    }

    /**
     * Nama atribut yang ramah saat ditampilkan pada pesan kesalahan.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return AturanProposal::attributes();
    }
}
