<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RecordChange
{
    // Dipanggil dalam transaksi setelah data dikunci dan izin diperiksa.
    public static function update(User $actor, Model $record, array $data, mixed $reason): void
    {
        $before = $record->getRawOriginal();
        $record->fill($data);
        if (! $record->isDirty()) {
            throw ValidationException::withMessages(['reason' => 'Belum ada data yang berubah.']);
        }
        $record->save();
        self::log($actor, $record, $before, $record->getAttributes(), $reason);
    }

    public static function log(User $actor, Model $record, array $before, ?array $after, mixed $reason): void
    {
        $reason = is_string($reason) ? trim($reason) : $reason;
        Validator::make(compact('reason'), ['reason' => ['required', 'string', 'min:3', 'max:1000']], [
            'reason.required' => 'Tuliskan alasan perubahan.',
            'reason.min' => 'Tuliskan alasan minimal 3 karakter.',
        ])->validate();

        $record->activityLogs()->create([
            'actor_id' => $actor->getKey(),
            'action' => Str::snake(class_basename($record)).($after === null ? '.deleted' : '.updated'),
            'from_status' => $before['status'] ?? null,
            'to_status' => $after['status'] ?? null,
            'metadata' => compact('reason', 'before', 'after'),
        ]);
    }
}
