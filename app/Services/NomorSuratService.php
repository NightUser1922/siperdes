<?php

namespace App\Services;

use App\Models\SuratKeluar;
use Carbon\Carbon;

class NomorSuratService
{
    public function generate(string $kodeKlasifikasi = '470', ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();
        $urutan = SuratKeluar::whereYear('tanggal_surat', $tanggal->year)
            ->where('kode_klasifikasi', $kodeKlasifikasi)
            ->lockForUpdate()
            ->count() + 1;

        return sprintf('%03d/%s/%d', $urutan, $kodeKlasifikasi, $tanggal->year);
    }
}
