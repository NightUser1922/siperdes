@extends('layouts.app')
@section('title', 'Ajukan Surat')
@section('content')
<div class="container" style="max-width:760px"><div class="card shadow-sm border-0"><div class="card-body p-4"><h3 class="text-success">Ajukan Permohonan Surat</h3><p class="text-muted">Petugas akan memeriksa permohonan Anda sebelum surat dapat diunduh.</p><form method="POST" action="/permohonan-surat">@csrf
<div class="mb-3"><label class="form-label">Jenis surat</label><input name="jenis_surat" class="form-control" value="{{ old('jenis_surat') }}" placeholder="Contoh: Surat Keterangan Domisili" required></div>
<div class="mb-3"><label class="form-label">Keperluan</label><textarea name="keperluan" class="form-control" rows="4" required>{{ old('keperluan') }}</textarea></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<button class="btn btn-success">Kirim Permohonan</button><a class="btn btn-light" href="/permohonan-surat">Batal</a></form></div></div></div>
@endsection
