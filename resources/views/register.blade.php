<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Daftar Warga - SIPERDES</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5" style="max-width:560px"><div class="card shadow-sm border-0"><div class="card-body p-4"><h3 class="text-success">Daftar Akun Warga</h3><p class="text-muted">Gunakan akun ini untuk mengajukan dan memantau surat.</p><form method="POST" action="/daftar">@csrf
<div class="mb-3"><label class="form-label">Nama lengkap</label><input name="nama" class="form-control" value="{{ old('nama') }}" required></div>
<div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" value="{{ old('username') }}" required></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Ulangi password</label><input type="password" name="password_confirmation" class="form-control" required></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<button class="btn btn-success w-100">Daftar</button></form><a class="d-block text-center mt-3" href="/">Kembali ke login</a></div></div></main></body></html>
