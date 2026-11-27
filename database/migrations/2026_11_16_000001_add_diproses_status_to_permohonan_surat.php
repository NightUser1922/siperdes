<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tb_permohonan_surat MODIFY status ENUM('Menunggu', 'Diproses', 'Disetujui', 'Ditolak') DEFAULT 'Menunggu'");
    }

    public function down(): void
    {
        DB::table('tb_permohonan_surat')->where('status', 'Diproses')->update(['status' => 'Menunggu']);
        DB::statement("ALTER TABLE tb_permohonan_surat MODIFY status ENUM('Menunggu', 'Disetujui', 'Ditolak') DEFAULT 'Menunggu'");
    }
};
