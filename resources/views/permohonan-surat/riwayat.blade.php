@extends('layouts.app')
@section('title', 'Lacak Permohonan Surat')
@section('content')
<div class="container" style="max-width:860px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h3 class="text-success mb-1">Lacak Proses Permohonan</h3><p class="text-muted mb-0">{{ $permohonan->kode_permohonan }} · {{ $permohonan->jenis_surat }}</p></div>
        <a href="{{ url('/permohonan-surat') }}" class="btn btn-light border">Kembali</a>
    </div>
    <div class="card border-0 shadow-sm"><div class="card-body p-4">
        @foreach($timeline as $item)
            <div class="d-flex gap-3 {{ !$loop->last ? 'pb-4 mb-4 border-bottom' : '' }}">
                <div class="text-{{ $item['status'] }} fs-4"><i class="bi bi-check-circle-fill"></i></div>
                <div><div class="fw-semibold">{{ $item['label'] }}</div><div>{{ $item['keterangan'] }}</div><small class="text-muted">{{ $item['waktu']?->format('d-m-Y H:i') ?? '-' }}</small></div>
            </div>
        @endforeach
    </div></div>
</div>
@endsection
