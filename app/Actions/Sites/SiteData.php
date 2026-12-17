<?php

namespace App\Actions\Sites;

use Illuminate\Support\Facades\Validator;

final class SiteData
{
    public const FIELDS = ['program_id', 'name', 'address', 'latitude', 'longitude'];

    public static function validated(array $input, bool $editing = false): array
    {
        $rules = [
            'program_id' => ['bail', 'required', 'integer', 'exists:programs,id'],
            'name' => ['bail', 'required', 'string', 'max:255'],
            'address' => ['bail', 'required', 'string', 'max:5000'],
            'latitude' => self::coordinateRules(90),
            'longitude' => self::coordinateRules(180),
        ];
        if ($editing) {
            $rules['reason'] = ['bail', 'required', 'string', 'min:3', 'max:1000'];
        }

        foreach (['name', 'address', 'reason'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }

        return Validator::make($input, $rules, [
            'program_id.required' => 'Pilih program induk lokasi.',
            'program_id.exists' => 'Program induk yang dipilih tidak tersedia.',
            'name.required' => 'Nama lokasi wajib diisi.',
            'address.required' => 'Alamat lokasi wajib diisi.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'decimal' => ':Attribute maksimal memiliki 7 angka desimal.',
            'reason.required' => 'Alasan perubahan wajib diisi.',
            'reason.min' => 'Alasan perubahan minimal 3 karakter.',
        ])->validate();
    }

    private static function coordinateRules(int $limit): array
    {
        return ['nullable', 'numeric', "between:-{$limit},{$limit}", 'decimal:0,7'];
    }
}
