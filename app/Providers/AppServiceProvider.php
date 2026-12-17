<?php

namespace App\Providers;

use App\Auth\Http\Responses\SharedLogoutResponse;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\ActivityRegistration;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\CarePlan;
use App\Models\CareRecord;
use App\Models\EnvironmentArticle;
use App\Models\FieldAssignment;
use App\Models\GalleryEntry;
use App\Models\GreenActionProposal;
use App\Models\GrowthObservation;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\TreeIssue;
use App\Models\TreeSpecies;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\ActivityRegistrationPolicy;
use App\Policies\AdoptionAgreementPolicy;
use App\Policies\AdoptionRequestPolicy;
use App\Policies\CarePlanPolicy;
use App\Policies\CareRecordPolicy;
use App\Policies\FieldAssignmentPolicy;
use App\Policies\GrowthObservationPolicy;
use App\Policies\ManagerOnlyPolicy;
use App\Policies\PlantingBatchPolicy;
use App\Policies\PlotPolicy;
use App\Policies\ProgramPolicy;
use App\Policies\SitePolicy;
use App\Policies\TreeIssuePolicy;
use App\Policies\TreePolicy;
use App\Policies\TreeSpeciesPolicy;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponseContract::class, SharedLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Table::configureUsing(fn (Table $table): Table => $table
            ->stackedOnMobile()
            ->recordActionsColumnLabel('Aksi')
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50]));

        RateLimiter::for('shared-login', function (Request $request): Limit {
            $identifier = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(5)->by(Str::transliterate($identifier.'|'.$request->ip()));
        });

        $managerOnlyModels = [
            Activity::class,
            ActivityLog::class,
            EnvironmentArticle::class,
            GalleryEntry::class,
            GreenActionProposal::class,
            PlantingBatch::class,
            Plot::class,
            Program::class,
            Site::class,
            TreeAdoptionAllocation::class,
            TreeSpecies::class,
            User::class,
        ];

        foreach ($managerOnlyModels as $model) {
            Gate::policy($model, ManagerOnlyPolicy::class);
        }

        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(Plot::class, PlotPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(TreeSpecies::class, TreeSpeciesPolicy::class);
        Gate::policy(Tree::class, TreePolicy::class);
        Gate::policy(PlantingBatch::class, PlantingBatchPolicy::class);

        Gate::policy(ActivityRegistration::class, ActivityRegistrationPolicy::class);
        Gate::policy(AdoptionAgreement::class, AdoptionAgreementPolicy::class);
        Gate::policy(AdoptionRequest::class, AdoptionRequestPolicy::class);
        Gate::policy(CarePlan::class, CarePlanPolicy::class);
        Gate::policy(CareRecord::class, CareRecordPolicy::class);
        Gate::policy(FieldAssignment::class, FieldAssignmentPolicy::class);
        Gate::policy(GrowthObservation::class, GrowthObservationPolicy::class);
        Gate::policy(TreeIssue::class, TreeIssuePolicy::class);

        // Livewire mengarahkan unggahan sementara ke disk 'tmp-for-tests' saat APP_ENV=testing.
        // Di PHPUnit, Livewire memanggil Storage::fake('tmp-for-tests'), sedangkan pada server HTTP Dusk
        // disk tersebut belum terdaftar sehingga endpoint /livewire/upload-file membalas HTTP 500.
        if ($this->app->environment('testing')
            && ! $this->app->runningInConsole()
            && ! config()->has('filesystems.disks.tmp-for-tests')
        ) {
            config([
                'filesystems.disks.tmp-for-tests' => [
                    'driver' => 'local',
                    'root' => storage_path('framework/testing/disks/tmp-for-tests'),
                    'throw' => false,
                ],
            ]);
        }
    }
}
