<?php
namespace App\Http\Controllers; use App\Models\PendudukTemporal; use App\Models\PermohonanSurat;
class WargaDashboardController extends Controller { public function index() { abort_unless(auth()->check() && auth()->user()->role === 'Warga', 403); $penduduk = PendudukTemporal::where('id_user', auth()->id())->first(); $permohonan = PermohonanSurat::where('id_user', auth()->id())->latest()->get(); return view('warga.dashboard', compact('penduduk', 'permohonan')); }}
