<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\File;

class QrVerificationService
{
    public function png(string $verificationUrl): string
    {
        return Builder::create()->writer(new PngWriter())->data($verificationUrl)->size(300)->margin(10)->build()->getString();
    }

    public function approvalImagePath(): string
    {
        $directory = storage_path('app/generated/surat_keluar');
        File::ensureDirectoryExists($directory);

        $path = $directory . DIRECTORY_SEPARATOR . 'qr-persetujuan-' . uniqid() . '.png';
        File::put($path, $this->png('Disetujui oleh Kepala Desa'));

        return $path;
    }
}
