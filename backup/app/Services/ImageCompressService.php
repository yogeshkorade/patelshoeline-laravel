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
        $directory = trim($directory, '/');
        Storage::disk('public')->makeDirectory($directory);

        $filename = Str::uuid()->toString().'.jpg';
        $relative = $directory.'/'.$filename;
        $absolute = Storage::disk('public')->path($relative);

        $sourcePath = $file->getRealPath();
        $mime = $file->getMimeType() ?: '';

        $src = match (true) {
            str_contains($mime, 'png') => @imagecreatefrompng($sourcePath),
            str_contains($mime, 'webp') && function_exists('imagecreatefromwebp') => @imagecreatefromwebp($sourcePath),
            str_contains($mime, 'gif') => @imagecreatefromgif($sourcePath),
            default => @imagecreatefromjpeg($sourcePath),
        };

        if (! $src) {
            return $file->store($directory, 'public');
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

        // Second-pass if still large (>350KB)
        if (is_file($absolute) && filesize($absolute) > 350 * 1024) {
            $img = @imagecreatefromjpeg($absolute);
            if ($img) {
                imagejpeg($img, $absolute, 45);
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
