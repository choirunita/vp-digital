<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pengguna dengan kata sandi sementara wajib menggantinya sebelum memakai menu lain. */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->must_change_pw && ! $request->routeIs('profile', 'profile.password', 'logout')) {
            return redirect()->route('profile')->with('flash', ['type' => 'warn', 'text' => 'Ganti kata sandi sementara Anda sebelum melanjutkan.']);
        }

        return $next($request);
    }
}
