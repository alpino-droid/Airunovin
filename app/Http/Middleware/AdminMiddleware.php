<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('admin.login')->with('error', 'Silakan login sebagai Administrator terlebih dahulu.');
        }

        if (!$user->isAdmin()) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak. Akun Anda saat ini (' . ($user->nama ?: $user->username) . ') bukan Administrator resmi.');
        }

        return $next($request);
    }
}
