<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengaktifkan atau menonaktifkan modul WhatsApp Bot secara global lewat WA_BOT_ENABLED.
 */
class EnsureWaBotSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('wabot.enabled', true)) {
            abort(404);
        }

        return $next($request);
    }
}
