<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Tidak Diizinkan - SIPERDES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <main class="container" style="max-width: 580px">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-5">
                <div class="display-4 mb-3">🙅</div>
                <h1 class="h3 text-success fw-bold">Ups, no no ya.</h1>
                <p class="text-muted mb-4">Akun Anda tidak memiliki akses ke halaman ini.</p>
                <a href="{{ url()->previous() === url()->current() ? url('/') : url()->previous() }}" class="btn btn-success px-4">Kembali</a>
            </div>
        </div>
    </main>
</body>
</html>
