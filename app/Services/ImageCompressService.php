<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class ImageCompressService
{
    public function storeCompressed(UploadedFile $file, string $directory = 'products', int $maxWidth = 1000, int $quality = 55): string
    {
        $sourcePath = $file->getRealPath() ?: '';
        if ($sourcePath === '' || ! is_file($sourcePath)) {
            return $file->store(trim($directory, '/'), 'public');
        }

        $mime = $file->getMimeType() ?: '';
        $path = $this->compressPathToStorage($sourcePath, $mime, $directory, $maxWidth, $quality);
        if ($path) {
            return $path;
        }

        return $file->store(trim($directory, '/'), 'public');
    }

    /** Compress an on-disk image (e.g. import folder) into public storage. */
    public function storeCompressedFromPath(string $sourcePath, string $directory = 'products', int $maxWidth = 1000, int $quality = 55): ?string
    {
        if (! is_file($sourcePath)) {
            return null;
        }

        $mime = mime_content_type($sourcePath) ?: '';

        return $this->compressPathToStorage($sourcePath, $mime, $directory, $maxWidth, $quality);
    }

    private function compressPathToStorage(string $sourcePath, string $mime, string $directory, int $maxWidth, int $quality): ?string
    {
        $directory = trim($directory, '/');
        Storage::disk('public')->makeDirectory($directory);

        $filename = Str::uuid()->toString().'.jpg';
        $relative = $directory.'/'.$filename;
        $absolute = Storage::disk('public')->path($relative);

        $src = match (true) {
            str_contains($mime, 'png') => @imagecreatefrompng($sourcePath),
            str_contains($mime, 'webp') && function_exists('imagecreatefromwebp') => @imagecreatefromwebp($sourcePath),
            str_contains($mime, 'gif') => @imagecreatefromgif($sourcePath),
            default => @imagecreatefromjpeg($sourcePath),
        };

        if (! $src) {
            $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $ext = 'jpg';
            }
            $filename = Str::uuid()->toString().'.'.$ext;
            $relative = $directory.'/'.$filename;
            $absolute = Storage::disk('public')->path($relative);
            if (! @copy($sourcePath, $absolute)) {
                return null;
            }

            return $relative;
        }

        $width = imagesx($src);
        $height = imagesy($src);

        if ($width > $maxWidth || $height > $maxWidth) {
            $ratio = min($maxWidth / max($width, 1), $maxWidth / max($height, 1));
            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));
            $dst = imagecreatetruecolor($newWidth, $newHeight);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($src);
            $src = $dst;
        }

        imagejpeg($src, $absolute, $quality);
        imagedestroy($src);

        // Second-pass if still large — keep quality closer to request so banners stay sharp.
        $limitKb = $quality >= 70 ? 550 : 350;
        $passQuality = max(48, min(70, $quality - 15));
        if (is_file($absolute) && filesize($absolute) > $limitKb * 1024) {
            $img = @imagecreatefromjpeg($absolute);
            if ($img) {
                imagejpeg($img, $absolute, $passQuality);
                imagedestroy($img);
            }
        }

        return $relative;
    }

    public function storeVideo(UploadedFile $file, string $directory = 'products/videos'): string
    {
        $directory = trim($directory, '/');
        Storage::disk('public')->makeDirectory($directory);

        $ffmpeg = $this->ffmpegBinary();
        if (! $ffmpeg) {
            return $file->store($directory, 'public');
        }

        $filename = Str::uuid()->toString().'.mp4';
        $relative = $directory.'/'.$filename;
        $absolute = Storage::disk('public')->path($relative);
        $source = $file->getRealPath();

        $process = new Process([
            $ffmpeg,
            '-y',
            '-i', $source,
            '-vf', 'scale=\'min(854,iw)\':\'min(480,ih)\':force_original_aspect_ratio=decrease',
            '-c:v', 'libx264',
            '-preset', 'veryfast',
            '-crf', '32',
            '-c:a', 'aac',
            '-b:a', '64k',
            '-movflags', '+faststart',
            $absolute,
        ]);
        $process->setTimeout(180);

        try {
            $process->run();
            if ($process->isSuccessful() && is_file($absolute) && filesize($absolute) > 0) {
                return $relative;
            }
        } catch (\Throwable) {
            // fall through to raw store
        }

        if (is_file($absolute)) {
            @unlink($absolute);
        }

        return $file->store($directory, 'public');
    }

    private function ffmpegBinary(): ?string
    {
        foreach (['ffmpeg', 'C:\\ffmpeg\\bin\\ffmpeg.exe', '/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'] as $bin) {
            try {
                $process = new Process([$bin, '-version']);
                $process->setTimeout(5);
                $process->run();
                if ($process->isSuccessful()) {
                    return $bin;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }
}
