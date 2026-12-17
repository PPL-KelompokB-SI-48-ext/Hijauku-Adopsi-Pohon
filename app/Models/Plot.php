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

    public function inUse(): bool
    {
        return ($this->trees_count ?? $this->trees()->count()) > 0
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
