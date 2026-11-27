<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendudukTemporal extends Model
{
    protected $table = 'penduduk_temporal';

    protected $fillable = [
        'id_user',
        'nik',
        'nama',
        'jenis_kelamin',
        'bin_binti',
        'tempat_lahir',
        'tanggal_lahir',
        'kewarganegaraan',
        'agama',
        'pekerjaan',
        'alamat',
        'last_used_at',
    ];

    public function user() { return $this->belongsTo(User::class, 'id_user', 'id_user'); }

    protected $casts = [
        'tanggal_lahir' => 'date',
        'last_used_at' => 'datetime',
    ];

    public function refreshLastUsedAt(): bool
    {
        return $this->forceFill([
            'last_used_at' => now(),
        ])->save();
    }

    public function isIdentityComplete(): bool
    {
        foreach (['nik', 'nama', 'jenis_kelamin', 'bin_binti', 'tempat_lahir', 'tanggal_lahir', 'kewarganegaraan', 'agama', 'pekerjaan', 'alamat'] as $field) {
            if (blank($this->{$field})) {
                return false;
            }
        }

        return true;
    }
}
