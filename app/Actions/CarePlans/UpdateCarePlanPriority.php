<?php

namespace App\Actions\CarePlans;

use App\Actions\CarePlans\Concerns\HandlesCarePlanAudit;
use App\Models\CarePlan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateCarePlanPriority
{
    use HandlesCarePlanAudit;

    /**
     * Update the care plan priority and record an audit log with the explicit reason.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, CarePlan $plan, array $attributes): CarePlan
    {
        Gate::forUser($actor)->authorize('update', $plan);

        if ($plan->status === 'cancelled') {
            throw ValidationException::withMessages([
                'priority' => 'Tidak dapat mengubah prioritas rencana perawatan yang telah dibatalkan.',
            ]);
        }

        $attributes = $this->trimStringAttribute($attributes, 'reason');

        $data = Validator::make($attributes, [
            'priority' => ['bail', 'required', 'string', 'in:low,normal,medium,high,urgent'],
            'reason' => ['bail', 'required', 'string', 'min:3', 'max:500'],
        ], [
            'priority.required' => 'Prioritas wajib dipilih.',
            'priority.in' => 'Prioritas yang dipilih tidak valid.',
            'reason.required' => 'Alasan perubahan prioritas wajib diisi.',
            'reason.min' => 'Alasan perubahan prioritas minimal 3 karakter.',
            'reason.max' => 'Alasan perubahan prioritas maksimal 500 karakter.',
        ])->validate();

        return $this->persistCarePlanWithAudit($actor, $plan, function (CarePlan $target) use ($data): array {
            $oldPriority = $target->priority ?? 'normal';
            $newPriority = $data['priority'];
            $target->priority = $newPriority;

            return [
                'action' => 'care_plan.priority_updated',
                'from_status' => null,
                'to_status' => null,
                'metadata' => [
                    'old_priority' => $oldPriority,
                    'new_priority' => $newPriority,
                    'reason' => $data['reason'],
                ],
            ];
        });
    }
}
