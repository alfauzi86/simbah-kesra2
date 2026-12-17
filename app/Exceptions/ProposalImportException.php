<?php

namespace App\Exceptions;

use RuntimeException;

class ProposalImportException extends RuntimeException
{
    /**
     * @param  array<int, string>  $rincian
     */
    public function __construct(private readonly array $rincian)
    {
        parent::__construct('Berkas impor proposal tidak valid.');
    }

    /**
     * Daftar kesalahan yang ditemukan saat membaca/memvalidasi berkas.
     *
     * @return array<int, string>
     */
    public function rincian(): array
    {
        return $this->rincian;
    }
}
