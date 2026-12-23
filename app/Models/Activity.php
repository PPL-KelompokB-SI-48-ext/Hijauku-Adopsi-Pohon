<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Validation\ValidationException;

class Activity extends Model
{
    protected $fillable = ['site_id', 'title', 'kind', 'starts_at', 'ends_at', 'quota', 'status'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'quota' => 'integer',
        ];
    }

    public function validateAttendanceTime(\DateTimeInterface $time): void
    {
        if (! $this->starts_at || $this->starts_at->gt($time)) {
            throw ValidationException::withMessages([
                'attended_at' => 'Waktu kehadiran tidak boleh lebih awal dari waktu mulai kegiatan.',
            ]);
        }
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ActivityRegistration::class);
    }

    public function occupiedSeatsCount(): int
    {
        return $this->registrations()
            ->whereIn('status', ActivityRegistration::OCCUPIED_STATUSES)
            ->count();
    }

    public function fieldAssignments(): HasMany
    {
        return $this->hasMany(FieldAssignment::class);
    }

    public function galleryEntries(): HasMany
    {
        return $this->hasMany(GalleryEntry::class);
    }
}
