<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait StreamsPrivatePhoto
{
    private function streamPrivatePhoto(Model $record, ?string $photoPath, string $missingMessage, bool $preview = false): StreamedResponse
    {
        Gate::authorize('downloadPhoto', $record);

        abort_if($photoPath === null, 404, $missingMessage);
        $disk = Storage::disk('private');
        abort_unless($disk->exists($photoPath), 404, 'File foto tidak ditemukan.');

        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if ($preview) {
            $mime = $disk->mimeType($photoPath);
            abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 415);

            return $disk->response($photoPath, null, ['Content-Type' => $mime] + $headers);
        }

        return $disk->download($photoPath, basename($photoPath), $headers);
    }
}
