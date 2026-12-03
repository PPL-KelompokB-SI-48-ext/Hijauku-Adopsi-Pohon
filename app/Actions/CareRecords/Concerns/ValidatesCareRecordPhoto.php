<?php

namespace App\Actions\CareRecords\Concerns;

use App\Models\CareRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

trait ValidatesCareRecordPhoto
{
    /**
     * Validasi path foto tersimpan dari komponen FileUpload Filament agar tetap privat dan tidak dipakai ulang.
     */
    protected function validateStoredPhotoPath(string $path, ?int $ignoreRecordId = null): string
    {
        $normalized = ltrim(trim($path), '/');

        if (! preg_match('/^care-records\/photos\/[A-Za-z0-9._-]+\.(jpg|jpeg|png|webp)$/i', $normalized)) {
            throw ValidationException::withMessages([
                'photo' => 'Bukti foto harus berformat JPG, PNG, atau WebP.',
            ]);
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($normalized)) {
            throw ValidationException::withMessages([
                'photo' => 'Berkas bukti foto tidak ditemukan di penyimpanan privat.',
            ]);
        }

        if ($disk->size($normalized) > 5120 * 1024) {
            throw ValidationException::withMessages([
                'photo' => 'Ukuran foto maksimal 5 MB.',
            ]);
        }

        $duplicateQuery = CareRecord::query()->where('photo_path', $normalized);
        if ($ignoreRecordId !== null) {
            $duplicateQuery->whereKeyNot($ignoreRecordId);
        }

        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'photo' => 'Berkas bukti foto tidak berasal dari unggahan baru yang valid.',
            ]);
        }

        return $normalized;
    }

    /**
     * Selesaikan input foto menjadi path pada disk privat, mendukung UploadedFile maupun path string Filament.
     */
    protected function resolvePhotoPath(mixed $photoInput, ?string $fallbackPath = null, ?int $ignoreRecordId = null): ?string
    {
        if ($photoInput instanceof UploadedFile) {
            return $photoInput->store('care-records/photos', 'private');
        }

        if (is_string($photoInput) && trim($photoInput) !== '') {
            return $this->validateStoredPhotoPath($photoInput, $ignoreRecordId);
        }

        if ($photoInput !== null && $photoInput !== '') {
            throw ValidationException::withMessages([
                'photo' => 'Bukti foto tidak valid.',
            ]);
        }

        return $fallbackPath;
    }
}
