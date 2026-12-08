<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;


class SetTahunSession
{
    /**
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->filled('tahun')) {
            session(['tahun' => (string) $request->input('tahun')]);
        } elseif (! session()->has('tahun') || session('tahun') === null) {
            session(['tahun' => date('Y')]);
        }

        return $next($request);
    }
}
