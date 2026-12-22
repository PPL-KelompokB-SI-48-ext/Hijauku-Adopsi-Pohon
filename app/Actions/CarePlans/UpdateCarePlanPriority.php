<?php

namespace App\Actions\CarePlans;

use App\Actions\CarePlans\Concerns\HandlesCarePlanAudit;
use App\Models\CarePlan;
use App\Models\User;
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
        $data = $this->authorizeAndValidateReason(
            actor: $actor,
            plan: $plan,
            attributes: $attributes,
            reasonLabel: 'Alasan perubahan prioritas',
            extraRules: [
                'priority' => ['bail', 'required', 'string', 'in:low,normal,medium,high,urgent'],
            ],
            extraMessages: [
                'priority.required' => 'Prioritas wajib dipilih.',
                'priority.in' => 'Prioritas yang dipilih tidak valid.',
            ],
        );

        return $this->persistLockedCarePlanUpdate($actor, $plan, function (CarePlan $locked) use ($data): array {
            if (! in_array($locked->status, ['draft', 'published'], true)) {
                throw ValidationException::withMessages([
                    'priority' => $locked->status === 'cancelled'
                        ? 'Tidak dapat mengubah prioritas rencana perawatan yang telah dibatalkan.'
                        : 'Prioritas hanya bisa diubah pada draf atau rencana terbit.',
                ]);
            }

            $oldPriority = $locked->priority ?? 'normal';
            $newPriority = $data['priority'];
            $locked->priority = $newPriority;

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
