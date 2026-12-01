<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PendudukTemporal;
use App\Models\PermohonanSurat;
use App\Models\SuratKeluar;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PermohonanSuratController extends Controller
{
    public function index()
    {
        $this->authorizeWarga();
        $permohonan = PermohonanSurat::with('suratKeluar')->where('id_user', auth()->id())->latest()->get();
        $identityComplete = $this->identityCompleteForCurrentWarga();

        return view('permohonan-surat.index', compact('permohonan', 'identityComplete'));
    }

    public function create()
    {
        $this->authorizeWarga();

        if (! $this->identityCompleteForCurrentWarga()) {
            return redirect('/permohonan-surat')->with('error', 'Lengkapi seluruh data diri sebelum mengajukan permohonan surat.');
        }

        return view('permohonan-surat.create');
    }

    public function store(Request $request)
    {
        $this->authorizeWarga();

        if (! $this->identityCompleteForCurrentWarga()) {
            return redirect('/warga/data-diri')->with('error', 'Lengkapi seluruh data diri sebelum mengajukan permohonan surat.');
        }

        $data = $request->validate(['jenis_surat' => 'required|string|max:100', 'keperluan' => 'required|string|max:1000']);
        $permohonan = PermohonanSurat::create($data + [
            'kode_permohonan' => 'PS-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
            'id_user' => auth()->id(),
        ]);
        AuditLog::catat($request, 'Ajukan permohonan', 'Permohonan Surat', 'Permohonan ' . $permohonan->kode_permohonan, null, 'permohonan_surat', $permohonan->id_permohonan);
        app(NotifikasiService::class)->kirimKeRole(
            ['Admin', 'Kepala Desa'],
            'Permohonan surat baru',
            auth()->user()->nama . ' mengajukan ' . $permohonan->jenis_surat . '.',
            '/admin/permohonan-surat',
            'info'
        );
        return redirect('/permohonan-surat')->with('success', 'Permohonan berhasil dikirim.');
    }

    public function adminIndex()
    {
        $this->authorizePetugas();
        $permohonan = PermohonanSurat::with(['warga.pendudukTemporal', 'suratKeluar'])->latest()->get();
        return view('permohonan-surat.admin', compact('permohonan'));
    }

    public function createSurat(PermohonanSurat $permohonan)
    {
        $this->authorizePetugas();
        abort_unless($permohonan->status === 'Menunggu', 422, 'Permohonan ini sudah diproses.');

        $penduduk = PendudukTemporal::where('id_user', $permohonan->id_user)->first();
        abort_unless($penduduk?->isIdentityComplete(), 422, 'Data diri warga belum lengkap.');

        return redirect('/surat-keluar/create/template?nik_penerima=' . urlencode($penduduk->nik) . '&id_permohonan=' . $permohonan->id_permohonan);
    }

    public function process(Request $request, PermohonanSurat $permohonan)
    {
        $this->authorizePetugas();
        abort_if(in_array($permohonan->status, ['Disetujui', 'Ditolak'], true), 422, 'Permohonan yang sudah disetujui atau ditolak tidak dapat diubah.');
        $data = $request->validate([
            'status' => 'required|in:Disetujui,Ditolak',
            'catatan_petugas' => 'nullable|string|max:1000',
            'nomor_surat' => 'nullable|string|max:100',
            'id_surat_keluar' => 'nullable|exists:tb_surat_keluar,id_surat_keluar',
        ]);
        $permohonan->update($data + ['diproses_oleh' => auth()->id(), 'diproses_pada' => now()]);
        AuditLog::catat($request, 'Proses permohonan', 'Permohonan Surat', $data['status'] . ' ' . $permohonan->kode_permohonan, null, 'permohonan_surat', $permohonan->id_permohonan);
        if ($data['status'] === 'Ditolak') {
            app(NotifikasiService::class)->kirimKeUser(
                $permohonan->id_user,
                'Permohonan surat ditolak',
                $data['catatan_petugas'] ?: 'Permohonan tidak dapat diproses.',
                '/permohonan-surat',
                'danger'
            );
        }
        return back()->with('success', 'Status permohonan diperbarui.');
    }

    public function download(PermohonanSurat $permohonan)
    {
        abort_unless(auth()->id() === $permohonan->id_user && $permohonan->status === 'Disetujui' && $permohonan->suratKeluar, 403);
        return redirect('/surat-keluar/' . $permohonan->id_surat_keluar . '/download');
    }

    public function history(PermohonanSurat $permohonan)
    {
        $this->authorizeWarga();
        abort_unless($permohonan->id_user === auth()->id(), 403);

        $permohonan->load(['suratKeluar', 'petugas']);
        $timeline = collect([
            [
                'label' => 'Permohonan dikirim',
                'keterangan' => 'Permohonan telah diterima dan menunggu verifikasi Admin.',
                'waktu' => $permohonan->created_at,
                'status' => 'primary',
            ],
        ]);

        if ($permohonan->suratKeluar) {
            $timeline->push([
                'label' => 'Surat dibuat oleh Admin',
                'keterangan' => 'Nomor surat ' . $permohonan->suratKeluar->nomor_surat . ' dibuat dan menunggu persetujuan Kepala Desa.',
                'waktu' => $permohonan->diproses_pada ?? $permohonan->suratKeluar->created_at,
                'status' => 'info',
            ]);
        }

        if ($permohonan->status === 'Disetujui') {
            $timeline->push([
                'label' => 'Surat disetujui Kepala Desa',
                'keterangan' => 'Surat telah disetujui dan siap diunduh.',
                'waktu' => $permohonan->suratKeluar?->approved_at ?? $permohonan->diproses_pada,
                'status' => 'success',
            ]);
        } elseif ($permohonan->status === 'Ditolak') {
            $timeline->push([
                'label' => 'Permohonan ditolak',
                'keterangan' => $permohonan->catatan_petugas ?: 'Permohonan tidak dapat diproses.',
                'waktu' => $permohonan->diproses_pada,
                'status' => 'danger',
            ]);
        }

        return view('permohonan-surat.riwayat', compact('permohonan', 'timeline'));
    }

    private function authorizeWarga(): void { abort_unless(auth()->check() && auth()->user()->role === 'Warga', 403); }
    private function authorizePetugas(): void { abort_unless(auth()->check() && in_array(auth()->user()->role, ['Admin', 'Kepala Desa'], true), 403); }

    private function identityCompleteForCurrentWarga(): bool
    {
        return PendudukTemporal::where('id_user', auth()->id())->first()?->isIdentityComplete() ?? false;
    }
}
