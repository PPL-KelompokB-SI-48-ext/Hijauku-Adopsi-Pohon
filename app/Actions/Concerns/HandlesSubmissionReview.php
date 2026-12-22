<?php

namespace App\Actions\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait HandlesSubmissionReview
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function validateReturnNote(array $attributes, string $label): string
    {
        if (isset($attributes['review_note']) && is_string($attributes['review_note'])) {
            $attributes['review_note'] = trim($attributes['review_note']);
        }

        $data = Validator::make($attributes, [
            'review_note' => ['bail', 'required', 'string', 'min:5', 'max:1000'],
        ], [
            'review_note.required' => "{$label} wajib diisi.",
            'review_note.string' => "{$label} harus berupa teks.",
            'review_note.min' => "{$label} minimal 5 karakter.",
            'review_note.max' => "{$label} maksimal 1000 karakter.",
        ])->validate();

        return $data['review_note'];
    }

    /**
     * @param  array{
     *     actor: User,
     *     owner_column: string,
     *     self_verify_message: string,
     *     allowed_statuses: list<string>,
     *     invalid_status_message: string,
     *     audit_action: string,
     *     to_status: string,
     *     metadata?: array<string, mixed>,
     *     lock_for_update?: bool,
     *     sync_raw_attributes?: bool,
     * }  $config
     * @param  callable(Model): void  $applyTransition
     */
    private function transitionReviewedSubmission(Model $subject, array $config, callable $applyTransition): Model
    {
        $actor = $config['actor'];
        Gate::forUser($actor)->authorize('verify', $subject);

        $ownerColumn = $config['owner_column'];
        if ((int) $actor->getKey() === (int) $subject->getAttribute($ownerColumn)) {
            throw ValidationException::withMessages([
                'verifier' => $config['self_verify_message'],
            ]);
        }

        $lockForUpdate = $config['lock_for_update'] ?? false;
        if (! $lockForUpdate && ! in_array($subject->getAttribute('status'), $config['allowed_statuses'], true)) {
            throw ValidationException::withMessages([
                'status' => $config['invalid_status_message'],
            ]);
        }

        return DB::transaction(function () use ($subject, $actor, $config, $applyTransition, $lockForUpdate): Model {
            $target = $lockForUpdate
                ? $subject->newQuery()->whereKey($subject->getKey())->lockForUpdate()->firstOrFail()
                : $subject;

            if ($lockForUpdate && ! in_array($target->getAttribute('status'), $config['allowed_statuses'], true)) {
                throw ValidationException::withMessages([
                    'status' => $config['invalid_status_message'],
                ]);
            }

            $fromStatus = $target->getAttribute('status');
            $target->setAttribute('status', $config['to_status']);
            $target->setAttribute('verified_by', $actor->getKey());
            $target->setAttribute('verified_at', now());
            $applyTransition($target);
            $target->save();

            $target->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => $config['audit_action'],
                'from_status' => $fromStatus,
                'to_status' => $config['to_status'],
                'metadata' => $config['metadata'] ?? [],
            ]);

            if ($config['sync_raw_attributes'] ?? false) {
                $subject->setRawAttributes($target->getAttributes(), true);
            }

            return $target;
        });
    }
}
