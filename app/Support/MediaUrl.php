<?php

namespace App\Support;

class MediaUrl
{
    public static function to(?string $path): string
    {
        $path = ltrim((string) $path, '/');
        if ($path === '') {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // New uploads land in public/uploads (works on hosts that block /storage symlink).
        if (is_file(public_path('uploads/'.$path))) {
            return self::absolute('uploads/'.$path);
        }

        // Legacy storage symlink path.
        if (is_file(public_path('storage/'.$path))) {
            return self::absolute('storage/'.$path);
        }

        // Fallback route streams from storage/app/public when public access is blocked.
        return self::absolute('media/'.$path);
    }

    /**
     * Prefer the current request host so mobile (LAN IP) gets reachable image URLs
     * instead of APP_URL localhost.
     */
    private static function absolute(string $relative): string
    {
        $relative = ltrim($relative, '/');

        try {
            if (! app()->runningInConsole() && request()) {
                $host = rtrim((string) request()->getSchemeAndHttpHost(), '/');
                if ($host !== '') {
                    return $host.'/'.$relative;
                }
            }
        } catch (\Throwable) {
            // fall through to asset()
        }

        return asset($relative);
    }
}
