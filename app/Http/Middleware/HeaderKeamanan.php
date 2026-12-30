<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HeaderKeamanan
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Content-Security-Policy' => "default-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        ]);

        // Data pasien jangan tersisa di cache peramban komputer bersama.
        if ($request->user() || ($request->hasSession() && $request->session()->has('tiket'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
