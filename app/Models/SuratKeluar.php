<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SuratKeluar extends Model
{
    public const STATUS_DOKUMEN_DRAFT = 'DRAFT';
    public const STATUS_DOKUMEN_FINAL = 'FINAL';
    public const STATUS_DOKUMEN_LOCKED = 'LOCKED';

    protected $table = 'tb_surat_keluar';

    protected $primaryKey = 'id_surat_keluar';

    protected $attributes = [
        'status_dokumen' => self::STATUS_DOKUMEN_DRAFT,
    ];

    protected $fillable = [
        'id_template',
        'nomor_surat',
        'kode_klasifikasi',
        'tanggal_surat',
        'tujuan',
        'perihal',
        'file_surat',
        'status_persetujuan',
        'status',
        'approved_by',
        'approved_at',
        'status_dokumen',
        'snapshot_identitas',
        'finalized_at',
        'locked_at',
        'google_drive_file_id',
        'verification_token',
        'data_template',
        'metode_pembuatan',
        'id_user'
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'snapshot_identitas' => 'array',
        'finalized_at' => 'datetime',
        'locked_at' => 'datetime',
        'approved_at' => 'datetime',
        'data_template' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (SuratKeluar $surat): void {
            if (blank($surat->verification_token)) {
                do {
                    $token = Str::random(48);
                } while (static::where('verification_token', $token)->exists());

                $surat->verification_token = $token;
            }
        });
    }

    public function templateSurat()
    {
        return $this->belongsTo(TemplateSurat::class, 'id_template', 'id_template');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }
}
