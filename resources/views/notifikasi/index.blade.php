@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="container" style="max-width:960px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h3 class="text-success mb-1">Notifikasi</h3><p class="text-muted mb-0">Informasi terbaru sesuai peran akun Anda.</p></div>
        @if($notifikasi->contains(fn ($item) => ! $item->dibaca_pada))<form method="POST" action="{{ url('/notifikasi/baca-semua') }}">@csrf @method('PATCH')<button class="btn btn-outline-success">Tandai Semua Dibaca</button></form>@endif
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card border-0 shadow-sm"><div class="list-group list-group-flush">
        @forelse($notifikasi as $item)
            <a href="{{ url('/notifikasi/' . $item->id_notifikasi . '/baca') }}" class="list-group-item list-group-item-action p-4 {{ $item->dibaca_pada ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between gap-3"><div><strong class="text-{{ $item->tipe === 'danger' ? 'danger' : ($item->tipe === 'success' ? 'success' : 'primary') }}">{{ $item->judul }}</strong><p class="mb-1">{{ $item->pesan }}</p><small class="text-muted">{{ $item->created_at->format('d-m-Y H:i') }}</small></div>@if(!$item->dibaca_pada)<span class="badge text-bg-success align-self-start">Baru</span>@endif</div>
            </a>
        @empty
            <div class="text-center text-muted p-5">Belum ada notifikasi.</div>
        @endforelse
    </div></div>
    <div class="mt-3">{{ $notifikasi->links() }}</div>
</div>
@endsection
