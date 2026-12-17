<?php

namespace App\Actions\Programs;

use Illuminate\Support\Facades\Validator;

final class ProgramData
{
    public static function validated(array $input, bool $activating = false): array
    {
        foreach (['name', 'objective'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }

        $required = $activating ? ':attribute wajib diisi sebelum diaktifkan.' : ':attribute wajib diisi.';

        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'objective' => ['required', 'string'],
            'starts_on' => ['bail', 'required', 'date_format:Y-m-d'],
            'ends_on' => ['bail', 'required', 'date_format:Y-m-d', 'after:starts_on'],
        ], [
            'required' => $required,
            'date_format' => ':attribute harus berupa tanggal yang valid.',
            'ends_on.after' => 'Tanggal akhir harus setelah tanggal mulai.',
        ], [
            'name' => 'Nama program',
            'objective' => 'Tujuan program',
            'starts_on' => 'Tanggal mulai',
            'ends_on' => 'Tanggal akhir',
        ])->validate();
    }
}
