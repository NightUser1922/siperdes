<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tb_surat_keluar')
            ->where(function ($query) {
                $query->whereNull('verification_token')->orWhere('verification_token', '');
            })
            ->orderBy('id_surat_keluar')
            ->chunkById(100, function ($suratKeluar): void {
                foreach ($suratKeluar as $surat) {
                    do {
                        $token = Str::random(48);
                    } while (DB::table('tb_surat_keluar')->where('verification_token', $token)->exists());

                    DB::table('tb_surat_keluar')
                        ->where('id_surat_keluar', $surat->id_surat_keluar)
                        ->update(['verification_token' => $token]);
                }
            }, 'id_surat_keluar');
    }

    public function down(): void
    {
        // Backfilled tokens are valid verification credentials and are retained on rollback.
    }
};
