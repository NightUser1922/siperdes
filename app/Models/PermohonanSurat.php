<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermohonanSurat extends Model
{
    protected $table = 'tb_permohonan_surat';
    protected $primaryKey = 'id_permohonan';

    protected $fillable = [
        'kode_permohonan', 'id_user', 'jenis_surat', 'nomor_surat', 'keperluan', 'catatan_petugas',
        'status', 'id_surat_keluar', 'diproses_oleh', 'diproses_pada',
    ];

    protected $casts = ['diproses_pada' => 'datetime'];

    public function warga() { return $this->belongsTo(User::class, 'id_user', 'id_user'); }
    public function suratKeluar() { return $this->belongsTo(SuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar'); }
    public function petugas() { return $this->belongsTo(User::class, 'diproses_oleh', 'id_user'); }
}
