<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssessmentAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->role === 'pegawai') {
            return $next($request);
        }

        if (session()->has('assessment_access_pegawai_id')) {
            return $next($request);
        }

        return redirect()->route('login')->with('error', 'Akses tidak diizinkan. Silakan login terlebih dahulu.');
    }
}
