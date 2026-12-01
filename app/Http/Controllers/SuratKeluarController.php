<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PendudukTemporal;
use App\Models\PermohonanSurat;
use App\Models\SuratKeluar;
use App\Models\TemplateSurat;
use App\Services\NomorSuratService;
use App\Services\NotifikasiService;
use App\Services\QrVerificationService;
use App\Services\TemplateSuratService;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SuratKeluarController extends Controller
{
    public function __construct(
        private TemplateSuratService $templateService,
        private NomorSuratService $nomorSuratService,
        private QrVerificationService $qrVerificationService
    ) {}

    public function index()
    {
        $suratKeluar = SuratKeluar::with('templateSurat')->orderBy('id_surat_keluar', 'desc')->get();

        return view('surat-keluar', compact('suratKeluar'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        return view('surat-keluar-create');
    }

    public function createManual()
    {
        $this->authorizeAdmin();

        return view('surat-keluar-create-manual');
    }

    public function createTemplate(Request $request)
    {
        $this->authorizeAdmin();
        $templates = $this->activeTemplates();
        $templatesForJs = $this->templatesForJs($templates);
        $selectedTemplateId = $request->query('id_template');
        $nikPenerima = trim((string) $request->query('nik_penerima', ''));
        $idPermohonan = $request->query('id_permohonan');
        $pendudukPenerima = null;
        $pendudukNotFound = false;

        if ($nikPenerima !== '') {
            $request->validate([
                'nik_penerima' => 'string|max:20',
                'id_template' => 'nullable|exists:tb_template_surat,id_template',
                'id_permohonan' => 'nullable|exists:tb_permohonan_surat,id_permohonan',
            ], [
                'nik_penerima.max' => 'NIK maksimal 20 karakter.',
                'id_template.exists' => 'Template surat tidak ditemukan.',
            ]);

            $pendudukPenerima = PendudukTemporal::where('nik', $nikPenerima)->first();
            $pendudukNotFound = !$pendudukPenerima;
        }

        return view('surat-keluar-create-template', compact(
            'templates',
            'templatesForJs',
            'selectedTemplateId',
            'nikPenerima',
            'idPermohonan',
            'pendudukPenerima',
            'pendudukNotFound'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $validated = $request->validate($this->rules(true), $this->templateMessages());
        $usesUpload = $request->hasFile('file_surat');
        $template = $usesUpload ? null : $this->templateFromRequest($validated['id_template'] ?? null);
        $pendudukPenerima = $template ? $this->pendudukFromRequest($request) : null;
        $templateData = $template ? $this->templateData($request, $template, $pendudukPenerima) : null;
        $namaFile = $usesUpload ? $this->simpanFileManual($request) : '';

        $suratKeluar = DB::transaction(function () use ($request, $validated, $usesUpload, $template, $pendudukPenerima, $templateData, $namaFile) {
            $kodeKlasifikasi = $validated['kode_klasifikasi'] ?? '470';
            $tanggalSurat = \Carbon\Carbon::parse($validated['tanggal_surat']);
            $nomorSurat = $validated['nomor_surat'] ?: $this->nomorSuratService->generate($kodeKlasifikasi, $tanggalSurat);

            if ($template) {
                $templateData['nomor_surat'] = $nomorSurat;
            }

            $suratKeluar = SuratKeluar::create([
                'id_template' => $template?->id_template,
                'nomor_surat' => $nomorSurat,
                'kode_klasifikasi' => $kodeKlasifikasi,
                'tanggal_surat' => $validated['tanggal_surat'],
                'tujuan' => $pendudukPenerima?->nama ?? $validated['tujuan'],
                'perihal' => $validated['perihal'],
                'file_surat' => $namaFile,
                'status_persetujuan' => 'Menunggu',
                'snapshot_identitas' => $pendudukPenerima ? $this->snapshotIdentitas($pendudukPenerima) : null,
                'data_template' => $templateData,
                'metode_pembuatan' => $usesUpload ? 'Upload' : 'Template',
                'id_user' => auth()->user()->id_user,
                'verification_token' => Str::random(48),
            ]);

            if ($template) {
                $namaFile = $this->generateFileSurat($suratKeluar, $template, $templateData);
                $suratKeluar->update(['file_surat' => $namaFile]);
                $pendudukPenerima->refreshLastUsedAt();
            }

            if (!empty($validated['id_permohonan'])) {
                $permohonan = PermohonanSurat::where('id_permohonan', $validated['id_permohonan'])
                    ->where('id_user', $pendudukPenerima?->id_user)
                    ->where('status', 'Menunggu')
                    ->firstOrFail();

                $permohonan->update([
                    'status' => 'Diproses',
                    'nomor_surat' => $suratKeluar->nomor_surat,
                    'id_surat_keluar' => $suratKeluar->id_surat_keluar,
                    'catatan_petugas' => 'Surat dibuat dan menunggu persetujuan Kepala Desa.',
                    'diproses_oleh' => auth()->id(),
                    'diproses_pada' => now(),
                ]);

                app(NotifikasiService::class)->kirimKeUser(
                    $permohonan->id_user,
                    'Surat sedang diproses',
                    'Surat ' . $suratKeluar->nomor_surat . ' telah dibuat dan menunggu persetujuan Kepala Desa.',
                    '/permohonan-surat',
                    'info'
                );
            }

            AuditLog::catat($request, 'Tambah data', 'Surat Keluar', 'Menambah surat keluar ' . $suratKeluar->nomor_surat, null, 'surat_keluar', $suratKeluar->id_surat_keluar);

            return $suratKeluar;
        });

        return redirect('/surat-keluar')->with('success', 'Data Surat Keluar berhasil disimpan!');
    }

    public function edit($id)
    {
        $this->authorizeAdmin();
        $suratKeluar = SuratKeluar::with('templateSurat')->where('id_surat_keluar', $id)->firstOrFail();
        abort_if($suratKeluar->status !== 'menunggu', 403, 'Surat yang sudah diproses tidak dapat diubah.');
        $templates = $this->activeTemplates($suratKeluar->id_template);
        $templatesForJs = $this->templatesForJs($templates);

        return view('surat-keluar-edit', compact('suratKeluar', 'templates', 'templatesForJs'));
    }

    public function history($id)
    {
        $this->authorizeAdminOrKades();
        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        $logs = AuditLog::with('user')->where(function ($query) use ($surat) {
            $query->where(['subjek_tipe' => 'surat_keluar', 'subjek_id' => $surat->id_surat_keluar])
                ->orWhere(function ($legacy) use ($surat) {
                    $legacy->where('aktivitas', 'like', '%||Surat Keluar||%')->where('aktivitas', 'like', '%' . $surat->nomor_surat . '%');
                });
        })->orderByDesc('waktu_akses')->get();
        return view('surat-riwayat', compact('surat', 'logs') + ['jenis' => 'Surat Keluar', 'kembali' => '/surat-keluar']);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();
        $suratKeluar = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        abort_if($suratKeluar->status !== 'menunggu', 422, 'Surat yang sudah diproses tidak dapat diubah.');
        $validated = $request->validate($this->rules(false));
        $usesUpload = $request->hasFile('file_surat');
        $template = (!$usesUpload && !empty($validated['id_template'])) ? $this->templateFromRequest($validated['id_template']) : null;
        $pendudukPenerima = $template ? $this->pendudukFromRequest($request) : null;
        $templateData = $template ? $this->templateData($request, $template, $pendudukPenerima) : null;

        $dataUpdate = [
            'nomor_surat' => $validated['nomor_surat'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'tujuan' => $validated['tujuan'],
            'perihal' => $validated['perihal'],
            'id_user' => auth()->user()->id_user,
        ];

        if ($usesUpload) {
            $this->hapusFileSurat($suratKeluar->file_surat);
            $dataUpdate['file_surat'] = $this->simpanFileManual($request);
            $dataUpdate['id_template'] = null;
            $dataUpdate['data_template'] = null;
            $dataUpdate['metode_pembuatan'] = 'Upload';
        } elseif ($template) {
            $dataUpdate['id_template'] = $template->id_template;
            $dataUpdate['data_template'] = $templateData;
            $dataUpdate['metode_pembuatan'] = 'Template';
        }

        $suratKeluar->update($dataUpdate);

        if ($template) {
            $namaFile = $this->generateFileSurat($suratKeluar->fresh(), $template, $templateData);
            $suratKeluar->update(['file_surat' => $namaFile]);
        }

        AuditLog::catat($request, 'Edit data', 'Surat Keluar', 'Memperbarui surat keluar ' . $suratKeluar->nomor_surat, null, 'surat_keluar', $suratKeluar->id_surat_keluar);

        return redirect('/surat-keluar')->with('success', 'Data Surat Keluar berhasil diperbarui!');
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin();
        $suratKeluar = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        abort_if($suratKeluar->status !== 'menunggu', 422, 'Surat yang sudah diproses tidak dapat dihapus.');
        $this->hapusFileSurat($suratKeluar->file_surat);

        $nomorSurat = $suratKeluar->nomor_surat;
        $suratKeluar->delete();
        AuditLog::catat($request, 'Hapus data', 'Surat Keluar', 'Menghapus surat keluar ' . $nomorSurat, null, 'surat_keluar', $id);

        return redirect('/surat-keluar')->with('success', 'Data Surat Keluar berhasil dihapus!');
    }

    public function approve(Request $request)
    {
        return $this->recordApproval($request, 'disetujui');
    }

    public function reject(Request $request)
    {
        return $this->recordApproval($request, 'ditolak');
    }
    public function previewTemplate(Request $request)
    {
        $this->authorizeAdmin();
        [$template, $data] = $this->validatedTemplatePreview($request);
        AuditLog::catat($request, 'Preview PDF', 'Surat Keluar', 'Preview PDF dari template ' . $template->nama_template);

        return $this->templateService->streamPdf($template, $data, $this->pdfName($request->nomor_surat ?: 'preview'));
    }

    public function downloadTemplate(Request $request)
    {
        $this->authorizeAdmin();
        [$template, $data] = $this->validatedTemplatePreview($request);
        AuditLog::catat($request, 'Download PDF', 'Surat Keluar', 'Download PDF dari template ' . $template->nama_template);

        return $this->templateService->downloadPdf($template, $data, $this->pdfName($request->nomor_surat ?: 'template'));
    }

    public function generate(Request $request, $id)
    {
        $this->authorizeAdmin();
        $suratKeluar = SuratKeluar::with('templateSurat')->where('id_surat_keluar', $id)->firstOrFail();

        $approvalStatuses = [strtolower((string) $suratKeluar->status), strtolower((string) $suratKeluar->status_persetujuan)];
        if (array_intersect($approvalStatuses, ['disetujui', 'ditolak'])) {
            return redirect('/surat-keluar')->with('error', 'Surat yang sudah disetujui atau ditolak tidak dapat digenerate ulang.');
        }

        if (!$suratKeluar->templateSurat || !$suratKeluar->data_template) {
            return redirect('/surat-keluar')->with('error', 'Surat ini tidak memiliki template untuk digenerate ulang.');
        }

        $namaFile = $this->generateFileSurat($suratKeluar, $suratKeluar->templateSurat, $suratKeluar->data_template);
        $suratKeluar->update(['file_surat' => $namaFile]);
        AuditLog::catat($request, 'Generate PDF', 'Surat Keluar', 'Generate ulang PDF surat keluar ' . $suratKeluar->nomor_surat, null, 'surat_keluar', $suratKeluar->id_surat_keluar);

        return redirect('/surat-keluar')->with('success', 'PDF Surat Keluar berhasil digenerate ulang!');
    }

    public function preview(Request $request, $id)
    {
        $suratKeluar = SuratKeluar::with('templateSurat')->where('id_surat_keluar', $id)->firstOrFail();
        AuditLog::catat($request, 'Preview PDF', 'Surat Keluar', 'Preview PDF surat keluar ' . $suratKeluar->nomor_surat, null, 'surat_keluar', $suratKeluar->id_surat_keluar);

        if ($this->isPdfFile($suratKeluar->file_surat)) {
            return response()->file(public_path('uploads/surat_keluar/' . $suratKeluar->file_surat));
        }

        if ($suratKeluar->templateSurat && $suratKeluar->data_template) {
            return $this->templateService->streamPdf($suratKeluar->templateSurat, $suratKeluar->data_template, $this->pdfName($suratKeluar->nomor_surat));
        }

        return redirect('/surat-keluar')->with('error', 'Preview PDF tidak tersedia untuk surat ini.');
    }

    public function download(Request $request, $id)
    {
        $suratKeluar = SuratKeluar::with('templateSurat')->where('id_surat_keluar', $id)->firstOrFail();

        if (auth()->user()?->role === 'Warga') {
            abort_unless(
                PermohonanSurat::where('id_surat_keluar', $suratKeluar->id_surat_keluar)
                    ->where('id_user', auth()->id())
                    ->where('status', 'Disetujui')
                    ->exists(),
                403
            );
        }

        AuditLog::catat($request, 'Download PDF', 'Surat Keluar', 'Download PDF surat keluar ' . $suratKeluar->nomor_surat, null, 'surat_keluar', $suratKeluar->id_surat_keluar);

        if ($this->fileExists($suratKeluar->file_surat)) {
            return response()->download(public_path('uploads/surat_keluar/' . $suratKeluar->file_surat));
        }

        if ($suratKeluar->templateSurat && $suratKeluar->data_template) {
            return $this->templateService->downloadPdf($suratKeluar->templateSurat, $suratKeluar->data_template, $this->pdfName($suratKeluar->nomor_surat));
        }

        return redirect('/surat-keluar')->with('error', 'File surat tidak tersedia.');
    }

    private function recordApproval(Request $request, string $status)
    {
        if (!auth()->check() || auth()->user()->role !== 'Kepala Desa') {
            abort(403);
        }

        $suratKeluar = SuratKeluar::where('id_surat_keluar', $request->route('id'))->firstOrFail();

        if ($suratKeluar->status !== 'menunggu') {
            return redirect('/surat-keluar')->with('error', 'Status persetujuan surat ini sudah diproses.');
        }

        $suratKeluar->update([
            'status' => $status,
            'status_persetujuan' => $status === 'disetujui' ? 'Disetujui' : 'Ditolak',
            'approved_by' => auth()->user()->id_user,
            'approved_at' => now(),
        ]);

        PermohonanSurat::where('id_surat_keluar', $suratKeluar->id_surat_keluar)
            ->where('status', 'Diproses')
            ->update([
                'status' => $status === 'disetujui' ? 'Disetujui' : 'Ditolak',
                'catatan_petugas' => $status === 'disetujui'
                    ? 'Surat telah disetujui oleh Kepala Desa dan siap diunduh.'
                    : 'Surat tidak disetujui oleh Kepala Desa.',
                'diproses_pada' => now(),
            ]);

        $permohonanWarga = PermohonanSurat::where('id_surat_keluar', $suratKeluar->id_surat_keluar)->first();
        if ($permohonanWarga) {
            app(NotifikasiService::class)->kirimKeUser(
                $permohonanWarga->id_user,
                $status === 'disetujui' ? 'Surat disetujui' : 'Surat ditolak',
                $status === 'disetujui'
                    ? 'Surat ' . $suratKeluar->nomor_surat . ' telah disetujui dan siap diunduh.'
                    : 'Surat ' . $suratKeluar->nomor_surat . ' tidak disetujui oleh Kepala Desa.',
                '/permohonan-surat',
                $status === 'disetujui' ? 'success' : 'danger'
            );
        }

        $suratKeluar->refresh();

        if ($status === 'disetujui' && $suratKeluar->templateSurat && $suratKeluar->data_template) {
            $namaFile = $this->generateFileSurat(
                $suratKeluar,
                $suratKeluar->templateSurat,
                $suratKeluar->data_template
            );
            $suratKeluar->update(['file_surat' => $namaFile]);
        }

        AuditLog::catat(
            $request,
            $status === 'disetujui' ? 'Setujui Surat Keluar' : 'Tolak Surat Keluar',
            'Surat Keluar',
            ucfirst($status) . ' surat keluar ' . $suratKeluar->nomor_surat,
            null,
            'surat_keluar',
            $suratKeluar->id_surat_keluar
        );

        return redirect('/surat-keluar')->with('success', 'Surat keluar berhasil ' . $status . '.');
    }
    private function rules(bool $create): array
    {
        $fileRule = $create ? 'nullable|required_without:id_template' : 'nullable';
        $templateRule = $create ? 'nullable|required_without:file_surat' : 'nullable';
        $tujuanRule = $create ? 'nullable|required_without:id_template|string|max:100' : 'required|string|max:100';

        return [
            'id_template' => $templateRule . '|exists:tb_template_surat,id_template',
            'id_permohonan' => 'nullable|exists:tb_permohonan_surat,id_permohonan',
            'nik_penerima' => 'nullable|required_with:id_template|string|max:20',
            'nomor_surat' => 'nullable|string|max:100',
            'kode_klasifikasi' => 'nullable|string|max:30',
            'tanggal_surat' => 'required|date',
            'tujuan' => $tujuanRule,
            'perihal' => 'required|string|max:255',
            'data_template' => 'nullable|array',
            'data_template.*' => 'nullable|string|max:1000',
            'file_surat' => $fileRule . '|mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx|max:5120',
        ];
    }

    private function validatedTemplatePreview(Request $request): array
    {
        $validated = $request->validate([
            'id_template' => 'required|exists:tb_template_surat,id_template',
            'nik_penerima' => 'required|string|max:20|exists:penduduk_temporal,nik',
            'nomor_surat' => 'nullable|string|max:100',
            'tanggal_surat' => 'required|date',
            'perihal' => 'required|string|max:255',
            'data_template' => 'nullable|array',
            'data_template.*' => 'nullable|string|max:1000',
        ], $this->templateMessages());

        $template = $this->templateFromRequest($validated['id_template']);
        $pendudukPenerima = $this->pendudukFromRequest($request);

        if (blank($validated['nomor_surat'] ?? null)) {
            $tanggalSurat = \Carbon\Carbon::parse($validated['tanggal_surat']);
            $request->merge([
                'nomor_surat' => $this->nomorSuratService->generate('470', $tanggalSurat),
            ]);
        }

        return [$template, $this->templateData($request, $template, $pendudukPenerima)];
    }

    private function activeTemplates(?int $includeId = null)
    {
        return TemplateSurat::query()
            ->where(function ($query) use ($includeId) {
                $query->where('status', 'Aktif');
                if ($includeId) {
                    $query->orWhere('id_template', $includeId);
                }
            })
            ->orderBy('nama_template')
            ->get();
    }

    private function templatesForJs($templates): array
    {
        return $templates->mapWithKeys(fn ($template) => [
            $template->id_template => [
                'nama_template' => $template->nama_template,
                'jenis_surat' => $template->jenis_surat,
                'placeholder' => array_values($this->templateService->placeholders($template)),
            ],
        ])->all();
    }

    private function templateFromRequest(?int $idTemplate): TemplateSurat
    {
        return TemplateSurat::where('id_template', $idTemplate)->firstOrFail();
    }

    private function templateData(Request $request, TemplateSurat $template, ?PendudukTemporal $pendudukPenerima = null): array
    {
        $manualData = $request->input('data_template', []);
        $pendudukData = $pendudukPenerima ? $this->pendudukPlaceholderData($pendudukPenerima) : [];
        $coreData = [
            'nomor_surat' => $request->nomor_surat,
            'tanggal_surat' => $request->tanggal_surat,
            'tujuan' => $pendudukPenerima?->nama ?? $request->tujuan,
            'perihal' => $request->perihal,
            'status' => '',
            'status_persetujuan' => '',
            'qr' => '',
            'QR' => '',
        ];

        $data = [];
        foreach ($this->templateService->placeholders($template) as $placeholder) {
            $data[$placeholder] = $coreData[$placeholder]
                ?? $pendudukData[$placeholder]
                ?? ($manualData[$placeholder] ?? '');
        }

        return $data;
    }

    private function pendudukFromRequest(Request $request): PendudukTemporal
    {
        $validated = $request->validate([
            'nik_penerima' => 'required|string|max:20|exists:penduduk_temporal,nik',
        ], $this->templateMessages());

        return PendudukTemporal::where('nik', $validated['nik_penerima'])->firstOrFail();
    }

    private function pendudukPlaceholderData(PendudukTemporal $penduduk): array
    {
        $tanggalLahir = $penduduk->tanggal_lahir?->format('d-m-Y');
        $tempatTanggalLahir = trim(implode(', ', array_filter([
            $penduduk->tempat_lahir,
            $tanggalLahir,
        ])));

        return [
            'nik' => $penduduk->nik,
            'nama' => $penduduk->nama,
            'bin_binti' => $penduduk->bin_binti,
            'tempat_tanggal_lahir' => $tempatTanggalLahir,
            'pekerjaan' => $penduduk->pekerjaan,
            'jenis_kelamin' => $penduduk->jenis_kelamin,
            'kewarganegaraan' => $penduduk->kewarganegaraan,
            'agama' => $penduduk->agama,
            'alamat' => $penduduk->alamat,
        ];
    }

    private function snapshotIdentitas(PendudukTemporal $penduduk): array
    {
        return [
            'nik' => $penduduk->nik,
            'nama' => $penduduk->nama,
            'jenis_kelamin' => $penduduk->jenis_kelamin,
            'bin_binti' => $penduduk->bin_binti,
            'tempat_lahir' => $penduduk->tempat_lahir,
            'tanggal_lahir' => $penduduk->tanggal_lahir?->toDateString(),
            'kewarganegaraan' => $penduduk->kewarganegaraan,
            'agama' => $penduduk->agama,
            'pekerjaan' => $penduduk->pekerjaan,
            'alamat' => $penduduk->alamat,
        ];
    }

    private function templateMessages(): array
    {
        return [
            'nik_penerima.required' => 'NIK penerima wajib dicari terlebih dahulu.',
            'nik_penerima.required_with' => 'NIK penerima wajib dicari terlebih dahulu.',
            'nik_penerima.exists' => 'Data penduduk dengan NIK tersebut tidak ditemukan.',
            'nik_penerima.max' => 'NIK maksimal 20 karakter.',
        ];
    }
    private function simpanFileManual(Request $request): ?string
    {
        if (!$request->hasFile('file_surat')) {
            return null;
        }

        File::ensureDirectoryExists(public_path('uploads/surat_keluar'));
        $file = $request->file('file_surat');
        $namaFile = 'SK_UPLOAD_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/surat_keluar'), $namaFile);

        return $namaFile;
    }

    private function generateFileSurat(SuratKeluar $suratKeluar, TemplateSurat $template, array $data): string
    {
        if ($suratKeluar->file_surat && str_starts_with($suratKeluar->file_surat, 'SK_TEMPLATE_')) {
            $this->hapusFileSurat($suratKeluar->file_surat);
        }

        $namaFile = 'SK_TEMPLATE_' . $suratKeluar->id_surat_keluar . '_' . time() . '.pdf';
        $qrPath = null;

        try {
            if ($suratKeluar->status === 'disetujui') {
                $data['status'] = 'Dokumen ini disetujui oleh Kepala Desa.';
                $data['status_persetujuan'] = 'Dokumen ini disetujui oleh Kepala Desa.';
                $qrPlaceholder = collect($this->templateService->placeholders($template))
                    ->first(fn (string $placeholder) => strtoupper($placeholder) === 'QR');

                if ($qrPlaceholder) {
                    if (blank($suratKeluar->verification_token)) {
                        do {
                            $token = Str::random(48);
                        } while (SuratKeluar::where('verification_token', $token)->exists());
                        $suratKeluar->verification_token = $token;
                        $suratKeluar->save();
                    }
                    $verificationUrl = $this->qrVerificationService->verificationUrl($suratKeluar->verification_token);
                    $qrPath = $this->qrVerificationService->approvalImagePath($verificationUrl);
                    $data[$qrPlaceholder] = [
                        'path' => $qrPath,
                        'width' => 72,
                        'height' => 72,
                        'ratio' => true,
                    ];
                }
            }

            return $this->templateService->savePdf($template, $data, $namaFile);
        } finally {
            if ($qrPath) {
                File::delete($qrPath);
            }
        }
    }

    private function hapusFileSurat(?string $namaFile): void
    {
        if (!$namaFile) {
            return;
        }

        $path = public_path('uploads/surat_keluar/' . $namaFile);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    private function isPdfFile(?string $namaFile): bool
    {
        return $this->fileExists($namaFile) && strtolower(pathinfo($namaFile, PATHINFO_EXTENSION)) === 'pdf';
    }

    private function fileExists(?string $namaFile): bool
    {
        return $namaFile && File::exists(public_path('uploads/surat_keluar/' . $namaFile));
    }

    private function pdfName(string $nomorSurat): string
    {
        $nomorSurat = preg_replace('/[^A-Za-z0-9_-]+/', '-', $nomorSurat) ?: 'surat-keluar';

        return 'Surat-Keluar-' . trim($nomorSurat, '-') . '.pdf';
    }
}
