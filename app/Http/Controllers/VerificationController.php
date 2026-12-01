<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Services\QrVerificationService;

class VerificationController extends Controller
{
    public function show(string $token, QrVerificationService $qr)
    {
        $surat = SuratKeluar::with('approvedBy')->where('verification_token', $token)->first();
        if (! $surat || $surat->status !== 'disetujui') {
            return response()->view('verifikasi-surat', ['surat' => null], 200);
        }

        $url = $qr->verificationUrl($surat->verification_token);
        $qrPng = base64_encode($qr->png($url));
        return view('verifikasi-surat', compact('surat', 'url', 'qrPng'));
    }
}
