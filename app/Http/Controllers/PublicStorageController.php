<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicStorageController extends Controller
{
    /**
     * Phục vụ tệp từ disk public khi web server shared hosting chặn symlink public/storage.
     */
    public function __invoke(string $path): BinaryFileResponse
    {
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($cleanPath)) {
            abort(404);
        }

        return response()->file($disk->path($cleanPath), [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
