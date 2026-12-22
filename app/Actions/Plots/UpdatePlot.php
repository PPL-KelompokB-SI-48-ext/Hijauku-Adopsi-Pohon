<?php

namespace App\Actions\Plots;

use App\Actions\RecordChange;
use App\Models\Plot;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UpdatePlot
{
    public function handle(User $actor, Plot $record, array $input): Plot
    {
        return DB::transaction(function () use ($actor, $record, $input): Plot {
            Site::query()->lockForUpdate()->findOrFail($record->site_id);
            $locked = Plot::query()->lockForUpdate()->findOrFail($record->getKey());
            Gate::forUser($actor)->authorize('update', $locked);
            $count = $locked->trees()->count();
            if ($count > 0 || $locked->plantingBatches()->exists()) {
                if (array_key_exists('code', $input) && $input['code'] !== $locked->code) {
                    throw ValidationException::withMessages(['code' => 'Kode petak yang sudah dipakai tidak bisa diubah.']);
                }
                $input['code'] = $locked->code;
            } elseif (is_string($input['code'] ?? null)) {
                $input['code'] = mb_strtoupper(trim($input['code']));
            }
            $data = Validator::make($input, [
                'code' => ['bail', 'required', 'string', 'max:40', Rule::unique('plots', 'code')->where('site_id', $locked->site_id)->ignore($locked)],
                'capacity' => ['required', 'integer', 'min:'.max(1, $count), 'max:65535'],
            ], [
                'code.unique' => 'Kode petak sudah digunakan pada lokasi ini.',
                'capacity.min' => 'Kapasitas minimal :min pohon. Periksa jumlah pohon yang sudah ditanam.',
            ])->validate();
            RecordChange::update($actor, $locked, $data, $input['reason'] ?? null);

            return $locked;
        });
    }
}
