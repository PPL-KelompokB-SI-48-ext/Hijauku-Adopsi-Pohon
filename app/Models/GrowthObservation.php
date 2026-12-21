<?php

namespace App\Models;

use App\Models\Concerns\HasWorkflowAuditSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthObservation extends Model
{
    use HasWorkflowAuditSummary;

    public const CONDITION_HEALTHY = 'healthy';

    public const CONDITION_FAIR = 'fair';

    public const CONDITION_NEEDS_RECOVERY = 'needs_recovery';

    protected $fillable = ['tree_id', 'observed_by', 'observed_on', 'height_cm', 'diameter_cm', 'condition', 'photo_path', 'status', 'verified_by', 'verified_at', 'review_note'];

    protected function casts(): array
    {
        return [
            'observed_on' => 'date',
            'verified_at' => 'datetime',
            'height_cm' => 'decimal:2',
            'diameter_cm' => 'decimal:2',
        ];
    }

    /**
     * Pilihan kondisi fisik pohon yang disepakati untuk pengamatan pertumbuhan.
     *
     * @return array<string, string>
     */
    public static function conditionOptions(): array
    {
        return [
            self::CONDITION_HEALTHY => 'Baik / Sehat',
            self::CONDITION_FAIR => 'Cukup Baik',
            self::CONDITION_NEEDS_RECOVERY => 'Perlu Pemulihan',
        ];
    }

    /**
     * Mengembalikan label kondisi pohon dalam Bahasa Indonesia.
     */
    public static function conditionLabel(string $condition): string
    {
        return self::conditionOptions()[$condition] ?? ucfirst(str_replace('_', ' ', $condition));
    }

    public function tree(): BelongsTo
    {
        return $this->belongsTo(Tree::class);
    }

    public function observer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'observed_by');
    }

    /**
     * @return array<string, string>
     */
    protected static function auditActionLabels(): array
    {
        return self::defaultAuditActionLabels('growth_observation', 'Pengamatan Diajukan');
    }

    /**
     * Batasi query ke pengamatan milik petugas tertentu.
     */
    public function scopeForObserver(Builder $query, User|int $user): Builder
    {
        $id = $user instanceof User ? $user->getKey() : $user;

        return $query->where('observed_by', $id);
    }

    /**
     * Batasi query hanya ke pengamatan yang telah terverifikasi pengelola.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', 'verified');
    }
}
