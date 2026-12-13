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
        if ($request->session()->get('work_area') !== $workArea) {
            return redirect()->route('work-area.choose');
        }

        return $next($request);
    }
}