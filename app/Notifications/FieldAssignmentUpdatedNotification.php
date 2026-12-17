<?php

namespace App\Notifications;

use App\Models\FieldAssignment;
use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FieldAssignmentUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly FieldAssignment $assignment,
        public readonly User $actor,
        public readonly string $reason,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly bool $reassigned,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $activityTitle = $this->assignment->activity?->title ?? 'Kegiatan lapangan';
        $treeCode = $this->assignment->tree?->code ?? '-';

        $cancelled = $this->toStatus === FieldAssignment::STATUS_CANCELLED;
        $title = $this->reassigned
            ? 'Penugasan Dialihkan ke Petugas Lain'
            : ($cancelled ? 'Penugasan Dibatalkan' : 'Perubahan Status/Detail Penugasan');

        $body = $this->reassigned
            ? sprintf(
                'Penugasan pohon %s pada "%s" telah dialihkan oleh %s (status: %s -> %s). Alasan: %s',
                $treeCode,
                $activityTitle,
                $this->actor->name,
                $this->fromStatus,
                $this->toStatus,
                $this->reason,
            )
            : sprintf(
                'Penugasan pohon %s pada "%s" %s oleh %s (status: %s -> %s). Alasan: %s',
                $treeCode,
                $activityTitle,
                $cancelled ? 'dibatalkan' : 'diperbarui',
                $this->actor->name,
                $this->fromStatus,
                $this->toStatus,
                $this->reason,
            );

        return array_merge(
            FilamentNotification::make()
                ->title($title)
                ->body($body)
                ->warning()
                ->getDatabaseMessage(),
            [
                'assignment_id' => $this->assignment->getKey(),
                'actor_id' => $this->actor->getKey(),
                'from_status' => $this->fromStatus,
                'to_status' => $this->toStatus,
                'reassigned' => $this->reassigned,
                'reason' => $this->reason,
            ],
        );
    }
}
