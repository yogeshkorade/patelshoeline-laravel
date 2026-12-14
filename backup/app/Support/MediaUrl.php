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
            return asset('uploads/'.$path);
        }

        // Legacy storage symlink path.
        if (is_file(public_path('storage/'.$path))) {
            return asset('storage/'.$path);
        }

        // Fallback route streams from storage/app/public when public access is blocked.
        return url('media/'.$path);
    }
}
