<?php

namespace App\Actions\CarePlans\Concerns;

use App\Models\CarePlan;
use App\Models\FieldAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait HandlesCarePlanAudit
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, array<int, string>>  $extraRules
     * @param  array<string, string>  $extraMessages
     * @return array<string, mixed>
     */
    private function authorizeAndValidateReason(
        User $actor,
        CarePlan $plan,
        array $attributes,
        string $reasonLabel,
        array $extraRules = [],
        array $extraMessages = [],
    ): array {
        Gate::forUser($actor)->authorize('update', $plan);
        $attributes = $this->trimStringAttribute($attributes, 'reason');

        $rules = array_merge($extraRules, [
            'reason' => ['bail', 'required', 'string', 'min:3', 'max:500'],
        ]);
        $messages = array_merge($extraMessages, [
            'reason.required' => "{$reasonLabel} wajib diisi.",
            'reason.min' => "{$reasonLabel} minimal 3 karakter.",
            'reason.max' => "{$reasonLabel} maksimal 500 karakter.",
        ]);

        return Validator::make($attributes, $rules, $messages)->validate();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function trimStringAttribute(array $attributes, string $key): array
    {
        if (isset($attributes[$key]) && is_string($attributes[$key])) {
            $attributes[$key] = trim($attributes[$key]);
        }

        return $attributes;
    }

    private function assertAssignmentMatchesTree(mixed $assignmentId, int $treeId): void
    {
        if (empty($assignmentId)) {
            return;
        }

        $assignment = FieldAssignment::query()->find($assignmentId);
        if ($assignment && $assignment->tree_id !== null && (int) $assignment->tree_id !== $treeId) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Penugasan lapangan tidak sesuai dengan pohon yang dipilih.',
            ]);
        }
    }

    /**
     * @param  callable(CarePlan): array{action: string, from_status: ?string, to_status: ?string, metadata: array<string, mixed>}  $mutate
     */
    private function persistLockedCarePlanUpdate(User $actor, CarePlan $plan, callable $mutate): CarePlan
    {
        return DB::transaction(function () use ($actor, $plan, $mutate): CarePlan {
            $locked = CarePlan::query()->lockForUpdate()->findOrFail($plan->getKey());
            Gate::forUser($actor)->authorize('update', $locked);

            return $this->saveAndLogCarePlan($actor, $locked, $mutate);
        });
    }

    /**
     * @param  callable(CarePlan): array{action: string, from_status: ?string, to_status: ?string, metadata: array<string, mixed>}  $mutate
     */
    private function persistCarePlanWithAudit(User $actor, CarePlan $plan, callable $mutate): CarePlan
    {
        return DB::transaction(fn (): CarePlan => $this->saveAndLogCarePlan($actor, $plan, $mutate));
    }

    /**
     * @param  callable(CarePlan): array{action: string, from_status: ?string, to_status: ?string, metadata: array<string, mixed>}  $mutate
     */
    private function saveAndLogCarePlan(User $actor, CarePlan $plan, callable $mutate): CarePlan
    {
        $audit = $mutate($plan);
        $plan->save();

        $plan->activityLogs()->create([
            'actor_id' => $actor->getKey(),
            'action' => $audit['action'],
            'from_status' => $audit['from_status'],
            'to_status' => $audit['to_status'],
            'metadata' => $audit['metadata'],
        ]);

        return $plan;
    }
}
