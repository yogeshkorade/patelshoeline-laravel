<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function show(string $path): BinaryFileResponse
    {
        $path = ltrim($path, '/');

        abort_if($path === '' || str_contains($path, '..'), 404);

        $candidates = [
            public_path('uploads/'.$path),
            public_path('storage/'.$path),
            storage_path('app/public/'.$path),
        ];

        foreach ($candidates as $absolute) {
            if (is_file($absolute)) {
                return response()->file($absolute);
            }
        }

        abort(404);
    }
}
