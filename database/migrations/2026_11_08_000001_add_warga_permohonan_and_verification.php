<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tb_user MODIFY role ENUM('Admin', 'Kepala Desa', 'Warga')");

        Schema::table('tb_surat_keluar', function (Blueprint $table) {
            $table->string('kode_klasifikasi', 30)->default('470')->after('nomor_surat');
            $table->string('verification_token', 64)->nullable()->unique()->after('google_drive_file_id');
        });

        Schema::create('tb_permohonan_surat', function (Blueprint $table) {
            $table->bigIncrements('id_permohonan');
            $table->string('kode_permohonan', 32)->unique();
            $table->unsignedBigInteger('id_user');
            $table->string('jenis_surat', 100);
            $table->text('keperluan');
            $table->text('catatan_petugas')->nullable();
            $table->enum('status', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->unsignedBigInteger('id_surat_keluar')->nullable();
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('tb_user');
            $table->foreign('id_surat_keluar')->references('id_surat_keluar')->on('tb_surat_keluar')->nullOnDelete();
            $table->foreign('diproses_oleh')->references('id_user')->on('tb_user')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_permohonan_surat');
        Schema::table('tb_surat_keluar', function (Blueprint $table) {
            $table->dropUnique(['verification_token']);
            $table->dropColumn(['kode_klasifikasi', 'verification_token']);
        });
        DB::statement("ALTER TABLE tb_user MODIFY role ENUM('Admin', 'Kepala Desa')");
    }
};
