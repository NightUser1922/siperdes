@extends('layouts.app')
@section('title', 'Input Data Mandiri')
@section('content')
@php
    $jenisKelaminOptions = ['Laki-laki', 'Perempuan'];
    $agamaOptions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];
@endphp
<div class="container" style="max-width:960px">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-success">Input Data Mandiri</h3>
            <p class="text-muted">Lengkapi identitas sesuai data kependudukan. Data akan diperiksa oleh Admin.</p>
            <form method="POST" action="/warga/data-diri">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">NIK <span class="text-danger">*</span></label><input required name="nik" maxlength="20" class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik', $penduduk?->nik) }}">@error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Nama Lengkap <span class="text-danger">*</span></label><input required name="nama" maxlength="150" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $penduduk?->nama) }}">@error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Jenis Kelamin</label><select name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror"><option value="">Pilih jenis kelamin</option>@foreach($jenisKelaminOptions as $option)<option value="{{ $option }}" @selected(old('jenis_kelamin', $penduduk?->jenis_kelamin) === $option)>{{ $option }}</option>@endforeach</select>@error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Bin/Binti</label><input name="bin_binti" maxlength="150" class="form-control @error('bin_binti') is-invalid @enderror" value="{{ old('bin_binti', $penduduk?->bin_binti) }}">@error('bin_binti')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Tempat Lahir</label><input name="tempat_lahir" maxlength="100" class="form-control @error('tempat_lahir') is-invalid @enderror" value="{{ old('tempat_lahir', $penduduk?->tempat_lahir) }}">@error('tempat_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control @error('tanggal_lahir') is-invalid @enderror" value="{{ old('tanggal_lahir', $penduduk?->tanggal_lahir?->format('Y-m-d')) }}">@error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Kewarganegaraan</label><input name="kewarganegaraan" maxlength="100" class="form-control @error('kewarganegaraan') is-invalid @enderror" value="{{ old('kewarganegaraan', $penduduk?->kewarganegaraan) }}">@error('kewarganegaraan')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Agama</label><select name="agama" class="form-select @error('agama') is-invalid @enderror"><option value="">Pilih agama</option>@foreach($agamaOptions as $option)<option value="{{ $option }}" @selected(old('agama', $penduduk?->agama) === $option)>{{ $option }}</option>@endforeach</select>@error('agama')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Pekerjaan</label><input name="pekerjaan" maxlength="100" class="form-control @error('pekerjaan') is-invalid @enderror" value="{{ old('pekerjaan', $penduduk?->pekerjaan) }}">@error('pekerjaan')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="3">{{ old('alamat', $penduduk?->alamat) }}</textarea>@error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <button class="btn btn-success mt-4"><i class="bi bi-save me-2"></i>Simpan Data</button>
            </form>
        </div>
    </div>
</div>
@endsection
