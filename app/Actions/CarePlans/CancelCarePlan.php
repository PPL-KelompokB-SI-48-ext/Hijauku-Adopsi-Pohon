<?php

namespace App\Actions\CarePlans;

use App\Actions\CarePlans\Concerns\HandlesCarePlanAudit;
use App\Models\CarePlan;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CancelCarePlan
{
    use HandlesCarePlanAudit;

    /**
     * Cancel a care plan and record an audit log with the mandatory reason.
     * Only plans in draft or published status can be cancelled.
     * Completed or already-cancelled plans are rejected.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, CarePlan $plan, array $attributes): CarePlan
    {
        $data = $this->authorizeAndValidateReason($actor, $plan, $attributes, 'Alasan pembatalan');

        return $this->persistLockedCarePlanUpdate($actor, $plan, function (CarePlan $locked) use ($data): array {
            if (! in_array($locked->status, ['draft', 'published'], true)) {
                throw ValidationException::withMessages(['status' => match ($locked->status) {
                    'cancelled' => 'Rencana perawatan ini sudah dibatalkan sebelumnya.',
                    'completed' => 'Rencana perawatan yang sudah selesai tidak dapat dibatalkan.',
                    default => 'Transisi status tidak diizinkan.',
                }]);
            }

            $oldStatus = $locked->status;
            $locked->status = 'cancelled';

            return [
                'action' => 'care_plan.cancelled',
                'from_status' => $oldStatus,
                'to_status' => 'cancelled',
                'metadata' => [
                    'reason' => $data['reason'],
                ],
            ];
        });
    }
}
