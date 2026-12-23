<?php

namespace App\Actions\PlantingBatches;

use App\Models\PlantingBatch;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class PlantingBatchInput
{
    public static function validate(array $attributes, ?PlantingBatch $batch = null): array
    {
        $input = self::normalize($attributes);
        $plot = $batch ? 'Petak' : 'Petak tanam';
        $code = $batch ? 'Kode kelompok' : 'Kode kelompok penanaman';
        $date = $batch ? 'Tanggal tanam' : 'Tanggal pelaksanaan penanaman';

        return Validator::make($input, self::rules($input, $batch), [
            'plot_id.required' => "{$plot} wajib dipilih.",
            'plot_id.exists' => "{$plot} yang dipilih tidak valid.",
            'code.required' => "{$code} wajib diisi.",
            'code.max' => "{$code} maksimal 40 karakter.",
            'code.unique' => "{$code} sudah digunakan pada petak ini.",
            'planted_on.required' => "{$date} wajib diisi.",
            'planted_on.before_or_equal' => "{$date} tidak boleh di masa depan.",
        ])->validate();
    }

    private static function normalize(array $attributes): array
    {
        $input = Arr::only($attributes, ['plot_id', 'code', 'planted_on', 'notes']);
        foreach (['code', 'notes'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = trim($input[$key]);
            }
        }
        if (($input['notes'] ?? null) === '') {
            $input['notes'] = null;
        }

        return $input;
    }

    private static function rules(array $input, ?PlantingBatch $batch): array
    {
        $plotId = $input['plot_id'] ?? $batch?->plot_id;
        $uniqueCode = Rule::unique('planting_batches', 'code')
            ->where('plot_id', is_numeric($plotId) ? (int) $plotId : null);
        $optional = [];
        if ($batch !== null) {
            $uniqueCode->ignore($batch);
            $optional = ['sometimes'];
        }

        return [
            'plot_id' => [...$optional, 'required', 'integer', 'exists:plots,id'],
            'code' => [...$optional, 'required', 'string', 'max:40', $uniqueCode],
            'planted_on' => [...$optional, 'required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
