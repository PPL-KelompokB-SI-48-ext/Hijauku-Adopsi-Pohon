<?php

namespace App\Actions\CarePlans;

use App\Actions\CarePlans\Concerns\HandlesCarePlanAudit;
use App\Models\CarePlan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CreateCarePlan
{
    use HandlesCarePlanAudit;

    /**
     * Create a care plan and record its initial audit event.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): CarePlan
    {
        Gate::forUser($actor)->authorize('create', CarePlan::class);

        $attributes = array_intersect_key($attributes, array_flip([
            'tree_id',
            'assignment_id',
            'planned_on',
            'action',
            'priority',
        ]));

        $attributes = $this->trimStringAttribute($attributes, 'action');

        if (array_key_exists('assignment_id', $attributes) && ($attributes['assignment_id'] === '' || $attributes['assignment_id'] === null)) {
            $attributes['assignment_id'] = null;
        }

        $data = Validator::make($attributes, [
            'tree_id' => ['bail', 'required', 'integer', 'exists:trees,id'],
            'assignment_id' => ['nullable', 'integer', 'exists:field_assignments,id'],
            'planned_on' => ['bail', 'required', 'date_format:Y-m-d'],
            'action' => ['required', 'string', 'max:1000'],
            'priority' => ['nullable', 'string', 'in:low,normal,medium,high,urgent'],
        ], [
            'tree_id.required' => 'Pohon wajib dipilih.',
            'tree_id.exists' => 'Pohon yang dipilih tidak valid.',
            'planned_on.required' => 'Tanggal target wajib diisi.',
            'planned_on.date_format' => 'Tanggal target harus berupa tanggal yang valid.',
            'action.required' => 'Aksi perawatan wajib diisi.',
            'priority.in' => 'Prioritas yang dipilih tidak valid.',
            'assignment_id.exists' => 'Penugasan yang dipilih tidak valid.',
        ])->validate();

        $this->assertAssignmentMatchesTree($data['assignment_id'] ?? null, (int) $data['tree_id']);

        return $this->persistCarePlanWithAudit($actor, new CarePlan, function (CarePlan $plan) use ($data): array {
            $plan->tree_id = $data['tree_id'];
            $plan->assignment_id = $data['assignment_id'] ?? null;
            $plan->planned_on = $data['planned_on'];
            $plan->action = $data['action'];
            $plan->priority = $data['priority'] ?? 'normal';
            $plan->status = 'draft';

            return [
                'action' => 'care_plan.created',
                'from_status' => null,
                'to_status' => 'draft',
                'metadata' => [
                    'assignment_id' => $plan->assignment_id,
                    'priority' => $plan->priority,
                ],
            ];
        });
    }
}
