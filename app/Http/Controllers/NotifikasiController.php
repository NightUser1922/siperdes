<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index()
    {
        $notifikasi = Notifikasi::where('id_user', auth()->id())->latest()->paginate(20);

        return view('notifikasi.index', compact('notifikasi'));
    }

    public function read(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->id_user === auth()->id(), 403);
        $notifikasi->update(['dibaca_pada' => now()]);

        return redirect($notifikasi->tautan ?: url()->previous());
    }

    public function readAll(Request $request)
    {
        Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
