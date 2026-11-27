<?php
namespace App\Http\Controllers; use App\Models\AuditLog; use App\Models\PendudukTemporal; use Illuminate\Http\Request; use Illuminate\Validation\Rule;
class WargaDataDiriController extends Controller
{
    public function edit()
    {
        $this->authorizeWarga();
        $penduduk = PendudukTemporal::where('id_user', auth()->id())->first();

        return view('warga.data-diri', compact('penduduk'));
    }

    public function save(Request $request)
    {
        $this->authorizeWarga();
        $penduduk = PendudukTemporal::where('id_user', auth()->id())->first();

        $data = $request->validate([
            'nik' => ['required', 'string', 'max:20', Rule::unique('penduduk_temporal', 'nik')->ignore($penduduk?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'bin_binti' => ['nullable', 'string', 'max:150'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'kewarganegaraan' => ['nullable', 'string', 'max:100'],
            'agama' => ['nullable', 'string', 'max:50'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string'],
        ]);

        $record = PendudukTemporal::updateOrCreate(
            ['id_user' => auth()->id()],
            $data + ['last_used_at' => now()]
        );

        AuditLog::catat($request, 'Simpan data mandiri', 'Data Warga', 'Memperbarui data warga ' . $record->nik);

        return redirect('/warga/dashboard')->with('success', 'Data diri berhasil disimpan dan siap diperiksa Admin.');
    }

    private function authorizeWarga(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'Warga', 403);
    }
}
