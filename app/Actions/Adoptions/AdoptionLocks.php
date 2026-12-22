<?php

namespace App\Actions\Adoptions;

use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Panggil di dalam transaksi. Kunci induk sebelum pohon dan alokasinya. */
final class AdoptionLocks
{
    public static function submittedRequest(User $actor, AdoptionRequest $request, string $ability): AdoptionRequest
    {
        $locked = AdoptionRequest::query()->lockForUpdate()->findOrFail($request->getKey());
        Gate::forUser($actor)->authorize($ability, $locked);

        if ($locked->status !== 'submitted') {
            throw ValidationException::withMessages($ability === 'withdraw'
                ? ['status' => 'Hanya permohonan yang belum diputuskan yang dapat ditarik.']
                : ['decision' => 'Hanya permohonan yang sudah diajukan yang dapat diputuskan.']);
        }

        return $locked;
    }

    public static function agreement(User $actor, AdoptionAgreement $agreement, string $ability): AdoptionAgreement
    {
        $locked = AdoptionAgreement::query()->lockForUpdate()->findOrFail($agreement->getKey());
        Gate::forUser($actor)->authorize($ability, $locked);

        return $locked;
    }

    public static function allocation(AdoptionAgreement $agreement): ?TreeAdoptionAllocation
    {
        $tree = Tree::query()->lockForUpdate()->findOrFail($agreement->tree_id);

        return TreeAdoptionAllocation::query()
            ->where('agreement_id', $agreement->getKey())
            ->where('request_id', $agreement->request_id)
            ->where('tree_id', $tree->getKey())
            ->lockForUpdate()
            ->first();
    }
}
