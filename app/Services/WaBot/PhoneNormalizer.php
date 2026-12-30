<?php

namespace App\Services\WaBot;

use App\Models\User;

class PhoneNormalizer
{
    /**
     * Normalisasi nomor telepon Indonesia menjadi format kanonik 628...
     */
    public static function normalize(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '' || $digits === null) {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Cari user aktif berdasarkan kecocokan nomor telepon terkanonisasi.
     */
    public static function findUserByPhone(string $waPhone): ?User
    {
        $target = self::normalize($waPhone);
        if ($target === '') {
            return null;
        }

        $localZero = str_starts_with($target, '62') ? '0' . substr($target, 2) : $target;
        $plus62 = '+' . $target;

        // Coba kueri langsung terlebih dahulu untuk performa tinggi
        $direct = User::query()
            ->where('is_active', true)
            ->whereIn('nomor_telepon', [$target, $localZero, $plus62])
            ->first();

        if ($direct) {
            return $direct;
        }

        // Fallback normalisasi format dengan spasi/tanda hubung pada database
        return User::query()
            ->where('is_active', true)
            ->whereNotNull('nomor_telepon')
            ->get()
            ->first(fn (User $u) => self::normalize($u->nomor_telepon) === $target);
    }
}
