<?php

namespace App\Actions\Trees;

use App\Enums\TreeCondition;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateTree
{
    /**
     * Catat pohon baru ke inventaris dengan validasi kapasitas petak dan keunikan kode.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): Tree
    {
        Gate::forUser($actor)->authorize('create', Tree::class);

        $targetPlotId = isset($attributes['plot_id']) ? (int) $attributes['plot_id'] : null;

        $input = array_intersect_key($attributes, array_flip([
            'species_id',
            'plot_id',
            'batch_id',
            'code',
            'planted_on',
            'initial_condition',
        ]));

        if (isset($input['code']) && is_string($input['code'])) {
            $input['code'] = trim($input['code']);
        }

        $validated = Validator::make($input, [
            'species_id' => [
                'required',
                'integer',
                Rule::exists('tree_species', 'id')->where('is_active', true),
            ],
            'plot_id' => [
                'required',
                'integer',
                'exists:plots,id',
            ],
            'batch_id' => [
                'nullable',
                'integer',
                Rule::exists('planting_batches', 'id')->where('plot_id', $targetPlotId),
            ],
            'code' => [
                'required',
                'string',
                'max:60',
                Rule::unique('trees', 'code'),
            ],
            'planted_on' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'initial_condition' => [
                'required',
                Rule::enum(TreeCondition::class),
            ],
        ], [
            'species_id.required' => 'Jenis pohon wajib dipilih.',
            'species_id.exists' => 'Jenis pohon yang dipilih tidak aktif atau tidak valid.',
            'plot_id.required' => 'Petak tanam wajib dipilih.',
            'plot_id.exists' => 'Petak tanam yang dipilih tidak valid.',
            'batch_id.exists' => 'Kelompok penanaman yang dipilih harus berada pada petak yang sama.',
            'code.required' => 'Kode pohon wajib diisi.',
            'code.unique' => 'Kode pohon sudah terdaftar.',
            'code.max' => 'Kode pohon maksimal 60 karakter.',
            'planted_on.required' => 'Tanggal tanam wajib diisi.',
            'planted_on.date' => 'Format tanggal tanam tidak valid.',
            'planted_on.before_or_equal' => 'Tanggal tanam tidak boleh di masa depan.',
            'initial_condition.required' => 'Kondisi awal pohon wajib diisi.',
            'initial_condition.Illuminate\Validation\Rules\Enum' => 'Kondisi awal pohon tidak valid.',
        ])->validate();

        return DB::transaction(function () use ($validated): Tree {
            $plot = Plot::query()
                ->lockForUpdate()
                ->findOrFail($validated['plot_id']);

            if ($plot->status !== 'open') {
                throw ValidationException::withMessages([
                    'plot_id' => 'Petak ini tidak terbuka untuk pencatatan pohon baru.',
                ]);
            }

            $currentTreesCount = $plot->trees()->count();

            if ($currentTreesCount >= (int) $plot->capacity) {
                throw ValidationException::withMessages([
                    'plot_id' => "Petak {$plot->code} sudah mencapai kapasitas maksimum ({$plot->capacity} pohon).",
                ]);
            }

            return Tree::query()->create($validated);
        }, attempts: 3);
    }
}
