<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'tb_notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = ['id_user', 'judul', 'pesan', 'tautan', 'tipe', 'dibaca_pada'];

    protected $casts = ['dibaca_pada' => 'datetime'];
}
