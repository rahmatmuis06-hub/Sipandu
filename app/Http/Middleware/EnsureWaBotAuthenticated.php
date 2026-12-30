<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan sesi login pada rute link khusus WhatsApp Bot (/wa-bot) tetap terisolasi.
 */
class EnsureWaBotAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi login WhatsApp Bot telah berakhir. Silakan login kembali.',
                ], 401);
            }

            return redirect()->route('wabot.index')
                ->with('info', 'Silakan masuk menggunakan akun SIPANDU Anda untuk mengakses konsol WhatsApp Bot.');
        }

        $user = Auth::user();
        if (isset($user->is_active) && !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('wabot.index')
                ->with('error', 'Akun Anda sedang dinonaktifkan.');
        }

        return $next($request);
    }
}
