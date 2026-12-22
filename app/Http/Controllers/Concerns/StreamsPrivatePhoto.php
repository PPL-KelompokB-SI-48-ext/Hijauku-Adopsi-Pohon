<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait StreamsPrivatePhoto
{
    private function streamPrivatePhoto(Model $record, ?string $photoPath, string $missingMessage): StreamedResponse
    {
        Gate::authorize('downloadPhoto', $record);

        abort_if($photoPath === null, 404, $missingMessage);
        abort_unless(Storage::disk('private')->exists($photoPath), 404, 'File foto tidak ditemukan.');

        return Storage::disk('private')->download($photoPath, basename($photoPath));
    }
}
