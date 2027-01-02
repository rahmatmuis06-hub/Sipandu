<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogExportActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!Auth::check()
            || $request->attributes->get('activity_export_logged') === true
            || $response->getStatusCode() >= 400) {
            return $response;
        }

        $disposition = (string) $response->headers->get('Content-Disposition', '');
        if ($disposition === '' || stripos($disposition, 'attachment') === false) {
            return $response;
        }

        $filename = $this->extractFilename($disposition);
        $routeName = $request->route()?->getName();
        $module = ActivityLogger::inferModuleFromRoute($routeName, $request->path());

        ActivityLogger::record(
            'exported',
            $module,
            "Mengunduh / mengekspor berkas: {$filename}",
            [
                'subject_label' => $filename,
                'changes' => [
                    'meta' => [
                        'file' => $filename,
                        'route' => $routeName ?? $request->path(),
                    ],
                ],
            ]
        );

        return $response;
    }

    private function extractFilename(string $disposition): string
    {
        if (preg_match('/filename\*=(?:UTF-8\'\')?"?([^";]+)"?/i', $disposition, $matches)) {
            return rawurldecode(trim($matches[1]));
        }

        if (preg_match('/filename="?([^";]+)"?/i', $disposition, $matches)) {
            return trim($matches[1]);
        }

        return 'berkas-ekspor';
    }
}
