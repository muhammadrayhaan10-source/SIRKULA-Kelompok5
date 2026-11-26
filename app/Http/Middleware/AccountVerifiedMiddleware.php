<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccountVerifiedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status_akun !== 'AKTIF') {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->with('error', 'Akun Anda sedang ditangguhkan. Hubungi CS Sirkula.');
        }

        if ($user?->email_verified_at) {
            return $next($request);
        }

        return redirect()->route('login')->with('warning', 'Akun Anda belum terverifikasi');
    }
}
