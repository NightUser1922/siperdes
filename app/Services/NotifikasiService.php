<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    public function kirimKeUser(int $userId, string $judul, string $pesan, ?string $tautan = null, string $tipe = 'info'): void
    {
        Notifikasi::create([
            'id_user' => $userId,
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'tipe' => $tipe,
        ]);
    }

    public function kirimKeRole(array $roles, string $judul, string $pesan, ?string $tautan = null, string $tipe = 'info'): void
    {
        User::whereIn('role', $roles)->pluck('id_user')->each(
            fn (int $userId) => $this->kirimKeUser($userId, $judul, $pesan, $tautan, $tipe)
        );
    }
}
