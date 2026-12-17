<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Tree extends Model
{
    use HasFactory;

    protected $fillable = ['species_id', 'plot_id', 'batch_id', 'code', 'planted_on', 'initial_condition'];

    protected function casts(): array
    {
        return ['planted_on' => 'date'];
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(TreeSpecies::class, 'species_id');
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function plantingBatch(): BelongsTo
    {
        return $this->belongsTo(PlantingBatch::class, 'batch_id');
    }

    public function adoptionRequests(): HasMany
    {
        return $this->hasMany(AdoptionRequest::class);
    }

    public function adoptionAllocation(): HasOne
    {
        return $this->hasOne(TreeAdoptionAllocation::class);
    }

    public function adoptionAllocations(): HasMany
    {
        return $this->hasMany(TreeAdoptionAllocation::class);
    }

    public function fieldAssignments(): HasMany
    {
        return $this->hasMany(FieldAssignment::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(TreeIssue::class);
    }

    public function carePlans(): HasMany
    {
        return $this->hasMany(CarePlan::class);
    }

    public function careRecords(): HasMany
    {
        return $this->hasMany(CareRecord::class);
    }

    public function growthObservations(): HasMany
    {
        return $this->hasMany(GrowthObservation::class);
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * Periksa apakah pohon sudah dipakai pada transaksi operasional atau adopsi.
     */
    public function hasTransactions(): bool
    {
        return $this->adoptionRequests()->exists()
            || $this->adoptionAllocations()->exists()
            || $this->issues()->exists()
            || $this->carePlans()->exists()
            || $this->careRecords()->exists()
            || $this->growthObservations()->exists()
            || $this->fieldAssignments()->exists();
    }

    /**
     * Batasi query hanya untuk pohon yang tersedia untuk diadopsi
     * (tidak memiliki alokasi berstatus awaiting_acceptance atau active).
     */
    public function scopeAvailableForAdoption(Builder $query): Builder
    {
        return $query->whereDoesntHave(
            'adoptionAllocations',
            fn (Builder $allocationQuery): Builder => $allocationQuery->whereIn(
                'status',
                TreeAdoptionAllocation::VALID_STATUSES,
            ),
        );
    }

    /**
     * Periksa apakah pohon tersedia untuk diadopsi.
     */
    public function isAvailableForAdoption(): bool
    {
        return ! $this->adoptionAllocations()
            ->whereIn('status', TreeAdoptionAllocation::VALID_STATUSES)
            ->exists();
    }

    /**
     * Batasi query untuk pohon yang layak diajukan adopsi oleh warga tertentu:
     * belum memiliki alokasi valid dan belum memiliki permohonan aktif dari warga tersebut.
     */
    public function scopeEligibleForAdoptionRequest(Builder $query, User $user): Builder
    {
        return $query
            ->availableForAdoption()
            ->whereDoesntHave(
                'adoptionRequests',
                fn (Builder $requestQuery): Builder => $requestQuery
                    ->where('requester_id', $user->getKey())
                    ->whereIn('status', ['draft', 'submitted']),
            );
    }

    /**
     * Periksa apakah pohon layak diajukan adopsi oleh warga tertentu.
     */
    public function isEligibleForAdoptionRequest(User $user): bool
    {
        if (! $this->isAvailableForAdoption()) {
            return false;
        }

        return ! $this->adoptionRequests()
            ->where('requester_id', $user->getKey())
            ->whereIn('status', ['draft', 'submitted'])
            ->exists();
    }

    public function scopeReportableBy(Builder $query, User $reporter): Builder
    {
        if ($reporter->isCitizen()) {
            return $query->whereHas('adoptionAllocations', function (Builder $allocation) use ($reporter): void {
                $allocation
                    ->where('status', 'active')
                    ->whereHas('agreement', fn (Builder $agreement) => $agreement
                        ->where('adopter_id', $reporter->getKey())
                        ->where('status', 'active'));
            });
        }

        if ($reporter->isFieldStaff()) {
            return $query->whereHas(
                'fieldAssignments',
                fn (Builder $assignment) => $assignment->where('assignee_id', $reporter->getKey())
            );
        }

        return $query->whereIn('trees.id', []);
    }

    /**
     * Pengamatan pertumbuhan terverifikasi paling baru untuk pohon ini.
     */
    public function latestVerifiedObservation(): HasOne
    {
        return $this->hasOne(GrowthObservation::class)
            ->ofMany(
                ['observed_on' => 'max', 'id' => 'max'],
                fn (Builder $query): Builder => $query->where('status', 'verified')
            );
    }

    /**
     * Pohon yang lebih dari N hari (default 30 hari) belum memiliki pengamatan terverifikasi.
     */
    public function scopeUnmonitored(Builder $query, int $days = 30): Builder
    {
        $cutoffDate = now()->subDays($days)->toDateString();

        return $query->whereDoesntHave('growthObservations', function (Builder $observationQuery) use ($cutoffDate): void {
            $observationQuery
                ->where('status', 'verified')
                ->whereDate('observed_on', '>=', $cutoffDate);
        });
    }
}
