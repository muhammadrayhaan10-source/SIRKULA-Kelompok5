<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * RBAC sisi server. Pemakaian di route: ->middleware('role:ADMIN') atau ->middleware('role:USER').
     * Guest dialihkan ke halaman login; pengguna dengan peran lain mendapat 403.
     * Peran dibaca dari tabel roles melalui relasi users.role_id.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('warning', 'Silakan login terlebih dahulu.');
        }

        if (in_array(Auth::user()->kodeRole(), $roles, true)) {
            return $next($request);
        }

        abort(403, 'Maaf, Anda tidak memiliki hak akses ke halaman ini.');
    }
}
