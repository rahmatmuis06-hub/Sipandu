<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengisolasi seluruh rute WhatsApp Bot agar hanya dapat diakses melalui subdomain khusus.
 */
class EnsureWaBotSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('wabot.enabled', true)) {
            abort(404);
        }

        $host = strtolower(trim($request->getHost()));
        $allowedHosts = (array) config('wabot.allowed_hosts', []);

        if (!in_array($host, $allowedHosts, true)) {
            abort(404);
        }

        URL::defaults(['wa_subdomain' => $host]);
        $request->route()?->forgetParameter('wa_subdomain');

        return $next($request);
    }
}
