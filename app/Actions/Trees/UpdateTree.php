<?php

namespace App\Actions\Trees;

use App\Enums\TreeCondition;
use App\Models\FieldAssignment;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateTree
{
    /**
     * Koreksi data inventaris pohon oleh pengelola dengan alasan wajib dan pencatatan jejak audit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, Tree $tree, array $attributes): Tree
    {
        Gate::forUser($actor)->authorize('update', $tree);

        $reason = trim((string) ($attributes['reason'] ?? ''));
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan koreksi inventaris pohon wajib diisi minimal 3 karakter.',
            ]);
        }

        $validated = $this->validateCorrection($tree, $attributes);

        return DB::transaction(function () use ($actor, $tree, $validated, $reason): Tree {
            $lockedTree = Tree::query()
                ->lockForUpdate()
                ->findOrFail($tree->getKey());

            if (isset($validated['code']) && $validated['code'] !== $lockedTree->code) {
                if ($lockedTree->hasTransactions()) {
                    throw ValidationException::withMessages([
                        'code' => 'Kode pohon tidak dapat diubah karena pohon sudah memiliki riwayat transaksi.',
                    ]);
                }
            }

            if (isset($validated['plot_id']) && (int) $validated['plot_id'] !== (int) $lockedTree->plot_id) {
                $currentPlot = Plot::query()->findOrFail($lockedTree->plot_id);
                $targetPlot = Plot::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['plot_id']);

                if ((int) $targetPlot->site_id !== (int) $currentPlot->site_id) {
                    $hasConflictingActiveAssignment = $lockedTree->fieldAssignments()
                        ->whereIn('status', [
                            FieldAssignment::STATUS_ASSIGNED,
                            FieldAssignment::STATUS_CONFIRMED,
                        ])
                        ->whereHas('activity', fn ($query) => $query->where('site_id', '!=', $targetPlot->site_id))
                        ->exists();

                    if ($hasConflictingActiveAssignment) {
                        throw ValidationException::withMessages([
                            'plot_id' => 'Pohon tidak dapat dipindahkan ke lokasi lain karena masih memiliki penugasan lapangan aktif pada lokasi kegiatan saat ini.',
                        ]);
                    }
                }

                if ($targetPlot->status !== 'open') {
                    throw ValidationException::withMessages([
                        'plot_id' => "Petak {$targetPlot->code} sedang tidak dibuka untuk penanaman.",
                    ]);
                }

                if ($targetPlot->trees()->count() >= (int) $targetPlot->capacity) {
                    throw ValidationException::withMessages([
                        'plot_id' => "Petak {$targetPlot->code} sudah mencapai kapasitas maksimum ({$targetPlot->capacity} pohon).",
                    ]);
                }
            }

            $oldAttributes = [
                'species_id' => $lockedTree->species_id,
                'plot_id' => $lockedTree->plot_id,
                'batch_id' => $lockedTree->batch_id,
                'code' => $lockedTree->code,
                'planted_on' => $lockedTree->planted_on?->toDateString(),
                'initial_condition' => $lockedTree->initial_condition,
            ];

            $lockedTree->fill($validated);
            $changes = $lockedTree->getDirty();

            if (! empty($changes)) {
                $lockedTree->save();

                $newAttributes = [
                    'species_id' => $lockedTree->species_id,
                    'plot_id' => $lockedTree->plot_id,
                    'batch_id' => $lockedTree->batch_id,
                    'code' => $lockedTree->code,
                    'planted_on' => $lockedTree->planted_on?->toDateString(),
                    'initial_condition' => $lockedTree->initial_condition,
                ];

                $lockedTree->activityLogs()->create([
                    'actor_id' => $actor->getKey(),
                    'action' => 'tree.updated',
                    'from_status' => $oldAttributes['initial_condition'],
                    'to_status' => $lockedTree->initial_condition,
                    'metadata' => [
                        'old' => $oldAttributes,
                        'new' => $newAttributes,
                        'reason' => $reason,
                    ],
                ]);
            }

            return $lockedTree;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validateCorrection(Tree $tree, array $attributes): array
    {
        $targetPlotId = isset($attributes['plot_id']) ? (int) $attributes['plot_id'] : (int) $tree->plot_id;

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

        $speciesRules = ['sometimes', 'required', 'exists:tree_species,id'];
        if (isset($input['species_id']) && (int) $input['species_id'] !== (int) $tree->species_id) {
            $speciesRules = [
                'sometimes',
                'required',
                Rule::exists('tree_species', 'id')->where('is_active', true),
            ];
        }

        return Validator::make($input, [
            'species_id' => $speciesRules,
            'plot_id' => ['sometimes', 'required', 'exists:plots,id'],
            'batch_id' => [
                'nullable',
                Rule::exists('planting_batches', 'id')->where('plot_id', $targetPlotId),
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:60',
                Rule::unique('trees', 'code')->ignore($tree->getKey()),
            ],
            'planted_on' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'initial_condition' => ['sometimes', 'required', Rule::enum(TreeCondition::class)],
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
    }
}
