<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Services\QrVerificationService;

class VerificationController extends Controller
{
    public function show(string $token, QrVerificationService $qr)
    {
        $surat = SuratKeluar::where('verification_token', $token)->firstOrFail();
        abort_unless($surat->status === 'disetujui', 404);
        $url = route('verifikasi.surat', $surat->verification_token);
        $qrPng = base64_encode($qr->png($url));
        return view('verifikasi-surat', compact('surat', 'url', 'qrPng'));
    }
}
