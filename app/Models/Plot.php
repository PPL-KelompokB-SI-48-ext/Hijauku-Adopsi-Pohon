<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Plot extends Model
{
    use HasFactory;

    protected $fillable = ['site_id', 'code', 'capacity', 'status'];

    public function remainingSpaces(): int
    {
        return $this->status === 'open' ? max(0, $this->capacity - $this->treeCount()) : 0;
    }

    public function capacityStatus(): string
    {
        return match ($this->status) {
            'draft' => 'Draf',
            'revision' => 'Revisi',
            'open' => $this->remainingSpaces() > 0 ? 'Tersedia' : 'Penuh',
            default => 'Ditutup',
        };
    }

    /** @return array{count: int, percentage: int, warning: bool} */
    public function occupancy(): array
    {
        $count = $this->treeCount();
        $capacity = (int) $this->capacity;

        return [
            'count' => $count,
            'percentage' => $capacity > 0 ? (int) round($count * 100 / $capacity) : 0,
            'warning' => $capacity > 0 && $count < $capacity && $count * 10 >= $capacity * 9,
        ];
    }

    private function treeCount(): int
    {
        return (int) ($this->trees_count ?? $this->trees()->count());
    }

    public function inUse(): bool
    {
        return $this->treeCount() > 0
            || ($this->planting_batches_exists ?? $this->plantingBatches()->exists());
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function trees(): HasMany
    {
        return $this->hasMany(Tree::class);
    }

    public function plantingBatches(): HasMany
    {
        return $this->hasMany(PlantingBatch::class);
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
