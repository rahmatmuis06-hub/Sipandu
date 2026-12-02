<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencegah input / persetujuan ganda akibat klik berulang atau jaringan lambat
 * serta mencegah browser menyajikan halaman status usang dari cache/bfcache.
 */
class PreventDuplicateSubmission
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        // 1. Pastikan halaman HTML terautentikasi tidak di-cache oleh browser (anti status usang)
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $response = $next($request);

            $contentType = (string) $response->headers->get('Content-Type', '');
            if ($response->isSuccessful() && str_contains(strtolower($contentType), 'text/html')) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', '0');
            }

            return $response;
        }

        // Abaikan logout/login agar tidak terblokir
        if ($request->is('logout', 'login', 'api/sync/*')) {
            return $next($request);
        }

        $userId = (int) Auth::id();
        $token = trim((string) ($request->input('_submission_token') ?: $request->header('X-Idempotency-Key', '')));

        $tokenCacheKey = null;
        if ($token !== '' && strlen($token) <= 128) {
            $tokenCacheKey = 'sipandu:idempotency:' . $userId . ':' . hash('sha256', $token);

            // Cache::add bersifat atomik: false berarti token pengiriman ini sudah pernah diterima
            if (!Cache::add($tokenCacheKey, 'processed', now()->addMinutes(10))) {
                return $this->duplicateResponse($request);
            }
        }

        // Kunci in-flight untuk mencegah 2 request paralel persis bersamaan dari user & endpoint yang sama
        $inflightKey = 'sipandu:inflight:' . $userId . ':' . md5($request->method() . '|' . $request->path());
        $lock = Cache::lock($inflightKey, 10);

        if (!$lock->get()) {
            if ($tokenCacheKey !== null) {
                Cache::forget($tokenCacheKey);
            }
            return $this->duplicateResponse($request);
        }

        try {
            $response = $next($request);

            // Jika gagal validasi pada request INI (422 atau errors baru di _flash.new), bebaskan token agar user bisa perbaiki input
            if ($tokenCacheKey !== null) {
                $newFlashKeys = $request->hasSession()
                    ? (array) $request->session()->get('_flash.new', [])
                    : [];
                $hasValidationErrors = $response->getStatusCode() === 422
                    || in_array('errors', $newFlashKeys, true);

                if ($hasValidationErrors || $response->getStatusCode() >= 500) {
                    Cache::forget($tokenCacheKey);
                }
            }

            return $response;
        } catch (ValidationException $e) {
            if ($tokenCacheKey !== null) {
                Cache::forget($tokenCacheKey);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($tokenCacheKey !== null) {
                Cache::forget($tokenCacheKey);
            }
            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function duplicateResponse(Request $request): Response
    {
        $message = 'Permintaan ini sudah diproses sebelumnya (input berulang akibat klik ganda/jaringan dicegah otomatis).';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'   => false,
                'duplicate' => true,
                'message'   => $message,
            ], 409);
        }

        return redirect()->back()->with('info', $message);
    }
}
