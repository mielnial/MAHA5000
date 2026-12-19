<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkArea
{
    public function handle(
        Request $request,
        Closure $next,
        string $workArea
    ): Response {
        $pegawai = $request->user();

        if (! $pegawai || $pegawai->area_kerja !== $workArea) {
            abort(403, 'Akun ini tidak memiliki akses ke bagian kerja tersebut.');
        }

        $request->session()->put('work_area', $workArea);

        return $next($request);
    }
}
