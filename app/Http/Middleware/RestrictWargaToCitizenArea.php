<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictWargaToCitizenArea
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role === 'Warga' && ! $request->is('warga/*', 'permohonan-surat', 'permohonan-surat/*', 'surat-keluar/*/download')) {
            return redirect('/warga/dashboard')->with('error', 'Akun Warga hanya dapat mengakses layanan mandiri.');
        }

        return $next($request);
    }
}
