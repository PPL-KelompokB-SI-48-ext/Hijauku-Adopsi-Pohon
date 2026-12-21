<?php

namespace Tests\Feature;

use App\Actions\Activities\UpdateActivity;
use App\Actions\CarePlans\CancelCarePlan;
use App\Actions\CarePlans\UpdateCarePlanPriority;
use App\Actions\DeleteUnusedRecord;
use App\Actions\Plots\UpdatePlot;
use App\Actions\Programs\UpdateProgram;
use App\Actions\Sites\UpdateSite;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\Activities\Pages\ListActivities;
use App\Filament\Manager\Resources\AdoptionAgreements\Pages\ListAdoptionAgreements;
use App\Filament\Manager\Resources\AdoptionRequests\Pages\ListAdoptionRequests;
use App\Filament\Manager\Resources\Plots\Pages\ListPlots;
use App\Filament\Manager\Resources\Programs\Pages\ListPrograms;
use App\Filament\Manager\Resources\Sites\Pages\ListSites;
use App\Filament\Manager\Resources\TreeSpecies\Pages\ListTreeSpecies;
use App\Models\Activity;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\CarePlan;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ManagerCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->create(['role' => UserRole::Manager, 'is_active' => true]);
        $this->actingAs($this->manager);
        Filament::setCurrentPanel('app');
    }

    public function test_long_notes_and_agreement_terms_remain_accessible_to_managers(): void
    {
        $text = str_repeat('Pohon peneduh. ', 12).'Catatan terakhir';
        $species = TreeSpecies::factory()->create(['care_notes' => $text]);
        $tree = Tree::factory()->create(['species_id' => $species->id]);
        $citizen = User::factory()->create(['role' => UserRole::Citizen]);
        $request = AdoptionRequest::create(['tree_id' => $tree->id, 'requester_id' => $citizen->id, 'reason' => $text, 'status' => 'approved']);
        $agreement = AdoptionAgreement::create(['request_id' => $request->id, 'tree_id' => $tree->id, 'adopter_id' => $citizen->id, 'terms' => $text, 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'status' => 'active']);
        foreach ([[ListTreeSpecies::class, $species], [ListAdoptionRequests::class, $request], [ListAdoptionAgreements::class, $agreement]] as [$list,$record]) {
            Livewire::test($list)->mountTableAction('view', $record)->assertMountedActionModalSee('Catatan terakhir');
        }
    }

    public function test_stale_forms_cannot_change_a_completed_care_plan(): void
    {
        $plan = CarePlan::create(['tree_id' => Tree::factory()->create()->id, 'planned_on' => '2027-02-01', 'action' => 'Siram', 'status' => 'draft', 'priority' => 'normal']);
        $plan->fresh()->update(['status' => 'completed']);
        foreach ([UpdateCarePlanPriority::class => 'priority', CancelCarePlan::class => 'status'] as $service => $field) {
            try {
                app($service)->handle($this->manager, $plan, ['priority' => 'high', 'reason' => 'Perubahan jadwal']);
                $this->fail('Rencana selesai tidak boleh diubah.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
        $this->assertSame('completed', $plan->fresh()->status);
        $this->assertSame('normal', $plan->fresh()->priority);
        $this->assertFalse($this->manager->can('publish', $plan->fresh()));
        $this->assertFalse($this->manager->can('delete', $plan->fresh()));
    }

    public function test_program_detail_edit_delete_and_audit_survive_deletion(): void
    {
        $p = Program::factory()->create();
        $input = ['name' => 'Kebun Baru', 'objective' => 'Merawat pohon', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'reason' => 'Koreksi tanggal'];
        Livewire::test(ListPrograms::class)
            ->callTableAction('edit', $p, ['ends_on' => '2027-01-01'] + $input)
            ->assertHasTableActionErrors(['ends_on' => 'after']);
        Livewire::test(ListPrograms::class)->callTableAction('edit', $p, $input)->assertHasNoTableActionErrors();
        $this->assertSame('Kebun Baru', $p->fresh()->name);
        $this->assertSame('draft', $p->fresh()->status);
        $log = $p->activityLogs()->sole();
        $this->assertSame($p->name, $log->metadata['before']['name']);
        $this->assertSame('Kebun Baru', $log->metadata['after']['name']);
        Livewire::test(ListPrograms::class)->mountTableAction('view', $p)->assertMountedActionModalSee(['Koreksi tanggal', $this->manager->name]);
        Livewire::test(ListPrograms::class)->callTableAction('delete', $p, ['reason' => ''])->assertHasTableActionErrors(['reason' => 'required']);
        $this->assertModelExists($p);
        Livewire::test(ListPrograms::class)->callTableAction('delete', $p, ['reason' => 'Draf ganda'])->assertHasNoTableActionErrors();
        $this->assertModelMissing($p);
        $this->assertDatabaseHas('activity_logs', ['action' => 'program.deleted', 'actor_id' => $this->manager->id, 'subject_id' => $p->id]);
        $this->assertSame('Draf ganda', $p->activityLogs()->where('action', 'program.deleted')->sole()->metadata['reason']);
    }

    public function test_program_rechecks_dependencies_and_status_under_lock(): void
    {
        $draft = Program::factory()->create();
        $stale = Program::withExists('sites')->findOrFail($draft->id);
        Site::factory()->create(['program_id' => $draft->id]);
        Livewire::test(ListPrograms::class)->assertTableActionHidden('delete', $draft);
        $this->expectException(AuthorizationException::class);
        app(DeleteUnusedRecord::class)->handle($this->manager, $stale, 'Tidak dipakai');
    }

    public function test_active_program_allows_text_only_and_history_is_read_only(): void
    {
        $p = Program::factory()->create();
        $p->update(['status' => 'active']);
        $input = ['name' => 'Pohon Kota', 'objective' => 'Lebih teduh', 'reason' => 'Perbaikan tujuan'];
        Livewire::test(ListPrograms::class)->assertTableActionHidden('delete', $p)->callTableAction('edit', $p, $input)->assertHasNoTableActionErrors();
        $this->assertSame('Pohon Kota', $p->fresh()->name);
        $this->assertSame($p->ends_on->toDateString(), $p->fresh()->ends_on->toDateString());
        try {
            app(UpdateProgram::class)->handle($this->manager, $p, $input + ['ends_on' => '2040-12-31']);
            $this->fail('Periode program aktif berubah.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ends_on', $e->errors());
        }
        foreach (['completed', 'archived'] as $state) {
            $p->update(['status' => $state]);
            Livewire::test(ListPrograms::class)->assertTableActionVisible('view', $p)->assertTableActionHidden('edit', $p)->assertTableActionHidden('delete', $p);
        }
    }

    public function test_program_cannot_be_forged_or_changed_by_other_roles(): void
    {
        $p = Program::factory()->create();
        $input = ['name' => 'Revisi', 'objective' => 'Tujuan', 'starts_on' => '2027-01-01', 'ends_on' => '2027-02-01', 'reason' => 'Koreksi', 'status' => 'archived', 'created_by' => $this->manager->id];
        $result = app(UpdateProgram::class)->handle($this->manager, $p, $input);
        $this->assertSame($p->created_by, $result->created_by);
        $this->assertSame('draft', $result->status);
        foreach ([UserRole::Citizen, UserRole::FieldStaff] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            foreach (['view', 'delete', 'update'] as $permission) {
                $this->assertFalse($user->can($permission, $p));
            }
        }
        $this->expectException(AuthorizationException::class);
        app(UpdateProgram::class)->handle($user, $p, $input);
    }

    public function test_plot_uniqueness_capacity_and_protection_after_planting(): void
    {
        $plot = Plot::factory()->create(['code' => 'LAMA', 'status' => 'open', 'capacity' => 10]);
        $other = Plot::factory()->create(['site_id' => $plot->site_id, 'code' => 'B02', 'status' => 'open']);
        $data = ['code' => ' b02 ', 'capacity' => 8, 'reason' => 'Ukur ulang'];
        Livewire::test(ListPlots::class)->callTableAction('edit', $plot, $data)->assertHasTableActionErrors(['code']);
        Livewire::test(ListPlots::class)->callTableAction('edit', $plot, ['code' => ' a01 '] + $data)->assertHasNoTableActionErrors();
        $this->assertSame('A01', $plot->fresh()->code);
        Tree::factory()->count(2)->create(['plot_id' => $plot->id]);
        Livewire::test(ListPlots::class)->assertTableActionHidden('delete', $plot)
            ->callTableAction('delete', $other, ['reason' => 'Salah input'])->assertHasNoTableActionErrors();
        $this->assertModelMissing($other);
        foreach (['capacity' => 1, 'code' => 'BARU'] as $field => $value) {
            try {
                app(UpdatePlot::class)->handle($this->manager, $plot, [$field => $value] + ['capacity' => 9, 'reason' => 'Koreksi']);
                $this->fail('Perubahan tidak sah.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
        $plot->update(['status' => 'closed']);
        $this->assertFalse($this->manager->can('update', $plot));
    }

    public function test_activity_and_site_history_cannot_be_rewritten(): void
    {
        $site = Site::factory()->create();
        $data = ['title' => 'Tanam bersama', 'site_id' => $site->id, 'kind' => 'planting', 'quota' => 10, 'starts_at' => '2027-02-15 10:00:00', 'ends_at' => '2027-02-15 12:00:00'];
        $activity = Activity::create(['status' => 'draft'] + $data);
        Livewire::test(ListActivities::class)->callTableAction('edit', $activity, ['title' => 'Tanam pagi', 'reason' => 'Perbaiki judul'] + $data)->assertHasNoTableActionErrors();
        $this->assertSame('Tanam pagi', $activity->fresh()->title);
        $this->assertSame('draft', $activity->fresh()->status);
        $this->assertFalse($this->manager->can('delete', $activity));
        $this->assertFalse($this->manager->can('forceDelete', $activity));
        try {
            app(UpdateSite::class)->handle($this->manager, $site, ['program_id' => Program::factory()->create()->id, 'reason' => 'Pindah program'] + $site->toArray());
            $this->fail('Lokasi yang sudah dipakai dipindah.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('program_id', $e->errors());
        }
        $unused = Site::factory()->create();
        Livewire::test(ListSites::class)->callTableAction('delete', $unused, ['reason' => 'Duplikat lokasi'])->assertHasNoTableActionErrors();
        $this->assertModelMissing($unused);
        $this->assertDatabaseHas('activity_logs', ['action' => 'site.deleted', 'subject_id' => $unused->id, 'actor_id' => $this->manager->id]);
        $activity->fresh()->update(['status' => 'open']);
        $this->expectException(AuthorizationException::class);
        app(UpdateActivity::class)->handle($this->manager,$activity,$data + ['reason' => 'Perbaiki judul']);
    }
}
