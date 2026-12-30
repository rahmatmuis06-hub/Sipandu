<?php

namespace App\Http\Middleware;

use App\Services\WaBot\WaBotSchemaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengaktifkan atau menonaktifkan modul WhatsApp Bot secara global lewat WA_BOT_ENABLED
 * sekaligus memastikan tabel WA Bot siap saat link /wa-bot diakses.
 */
class EnsureWaBotSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('wabot.enabled', true)) {
            abort(404);
        }

        WaBotSchemaService::ensureTables();

        return $next($request);
    }
}
