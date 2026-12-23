<?php

namespace Tests\Feature;

use App\Actions\CareRecords\CreateCareRecord;
use App\Enums\UserRole;
use App\Filament\FieldStaff\Resources\CareRecords\Pages\CreateCareRecord as CreateCareRecordPage;
use App\Filament\FieldStaff\Resources\CareRecords\Pages\ListCareRecords;
use App\Models\Activity;
use App\Models\CarePlan;
use App\Models\CareRecord;
use App\Models\FieldAssignment;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CareRecordCreationTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------ helpers

    private function fieldStaff(): User
    {
        return User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
    }

    private function manager(): User
    {
        return User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    private function citizen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);
    }

    private function createTree(string $code = 'PH-001'): Tree
    {
        $program = Program::query()->firstOrCreate(
            ['name' => 'Program Hijau'],
            [
                'objective' => 'Konservasi lingkungan',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
                'status' => 'active',
            ],
        );

        $site = Site::query()->firstOrCreate(
            ['program_id' => $program->id, 'name' => 'Taman Kota'],
            ['address' => 'Jl. Hijau No. 1'],
        );

        $plot = Plot::query()->firstOrCreate(
            ['site_id' => $site->id, 'code' => 'A-01'],
            ['capacity' => 50],
        );

        $species = TreeSpecies::query()->firstOrCreate(
            ['name' => 'Trembesi'],
            ['care_notes' => 'Penyiraman teratur'],
        );

        return Tree::query()->create([
            'species_id' => $species->id,
            'plot_id' => $plot->id,
            'code' => $code,
            'planted_on' => '2026-02-01',
            'initial_condition' => 'good',
        ]);
    }

    private function createAssignment(User $staff, Tree $tree): FieldAssignment
    {
        $activity = Activity::query()->create([
            'site_id' => $tree->plot->site_id,
            'title' => 'Perawatan Rutin',
            'kind' => 'care',
            'starts_at' => '2026-11-08 08:00:00',
            'ends_at' => '2026-11-08 12:00:00',
            'status' => 'scheduled',
            'quota' => 10,
        ]);

        return FieldAssignment::query()->create([
            'activity_id' => $activity->id,
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'due_at' => '2026-11-15 17:00:00',
            'status' => 'assigned',
        ]);
    }

    private function openFieldStaffPanelAs(User $staff): void
    {
        $this->actingAs($staff);
        Filament::setCurrentPanel('petugas');
    }

    // ------------------------------------------------------------------ tests

    public function test_field_staff_can_create_care_record_for_assigned_tree(): void
    {
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-001');
        $this->createAssignment($staff, $tree);

        $record = app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Pemupukan organik dan penggemburan tanah.',
            'photo' => null,
        ]);

        $this->assertDatabaseHas('care_records', [
            'id' => $record->id,
            'tree_id' => $tree->id,
            'performed_by' => $staff->id,
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $staff->getKey(),
            'action' => 'care_record.created',
            'subject_type' => CareRecord::class,
            'subject_id' => $record->getKey(),
            'to_status' => 'submitted',
        ]);
    }

    public function test_field_staff_can_create_care_record_with_plan_reference(): void
    {
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-002');
        $this->createAssignment($staff, $tree);

        $plan = CarePlan::query()->create([
            'tree_id' => $tree->id,
            'planned_on' => '2026-11-10',
            'action' => 'Pemangkasan sanitasi',
            'status' => 'published',
        ]);

        $record = app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => $plan->id,
            'performed_on' => '2026-11-10',
            'action' => 'Pemangkasan ranting kering selesai.',
            'photo' => null,
        ]);

        $this->assertSame($plan->id, $record->plan_id);
        $this->assertSame('submitted', $record->status);
    }

    public function test_field_staff_cannot_create_record_for_unassigned_tree(): void
    {
        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-003');
        // Sengaja tidak buat assignment untuk staff ini

        $this->expectException(ValidationException::class);

        app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Penyiraman tidak diizinkan.',
            'photo' => null,
        ]);
    }

    public function test_care_record_requires_tree_action_and_date(): void
    {
        $staff = $this->fieldStaff();
        $this->openFieldStaffPanelAs($staff);

        Livewire::test(CreateCareRecordPage::class)
            ->call('create')
            ->assertHasFormErrors([
                'tree_id' => 'required',
                'performed_on' => 'required',
                'action' => 'required',
            ]);

        $this->assertDatabaseCount('care_records', 0);
    }

    public function test_plan_id_must_match_tree(): void
    {
        $staff = $this->fieldStaff();
        $treeA = $this->createTree('PH-010');
        $treeB = $this->createTree('PH-011');
        $this->createAssignment($staff, $treeA);

        $planForB = CarePlan::query()->create([
            'tree_id' => $treeB->id,
            'planned_on' => '2026-11-10',
            'action' => 'Perawatan pohon B',
            'status' => 'published',
        ]);

        $this->expectException(ValidationException::class);

        app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $treeA->id,
            'plan_id' => $planForB->id,   // plan milik treeB bukan treeA
            'performed_on' => '2026-11-10',
            'action' => 'Realisasi salah rencana.',
            'photo' => null,
        ]);
    }

    public function test_photo_size_limit_enforced(): void
    {
        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-020');
        $this->createAssignment($staff, $tree);

        $this->expectException(ValidationException::class);

        // Buat file fake 6 MB (> 5 MB limit) tanpa butuh ekstensi GD
        $bigPhoto = UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg');

        app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Foto terlalu besar.',
            'photo' => $bigPhoto,
        ]);
    }

    public function test_photo_type_validation(): void
    {
        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-021');
        $this->createAssignment($staff, $tree);

        $this->expectException(ValidationException::class);

        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Upload file bukan gambar.',
            'photo' => $invalidFile,
        ]);
    }

    public function test_photo_is_stored_on_private_disk(): void
    {
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-022');
        $this->createAssignment($staff, $tree);

        // Simulasi foto JPEG 100 KB tanpa ekstensi GD
        $photo = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');

        $record = app(CreateCareRecord::class)->handle($staff, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Pemangkasan berkala.',
            'photo' => $photo,
        ]);

        $this->assertNotNull($record->photo_path);
        Storage::disk('private')->assertExists($record->photo_path);
    }

    public function test_non_field_staff_cannot_create_care_record(): void
    {
        $mgr = $this->manager();
        $citizen = $this->citizen();
        $tree = $this->createTree('PH-030');

        $this->assertFalse($mgr->can('create', CareRecord::class));
        $this->assertFalse($citizen->can('create', CareRecord::class));

        $this->expectException(AuthorizationException::class);

        app(CreateCareRecord::class)->handle($mgr, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Manager tidak bisa catat realisasi.',
            'photo' => null,
        ]);
    }

    public function test_created_record_is_scoped_to_performer(): void
    {
        Storage::fake('private');

        $staffA = $this->fieldStaff();
        $staffB = $this->fieldStaff();
        $tree = $this->createTree('PH-040');
        $this->createAssignment($staffA, $tree);

        // staffA buat record
        $record = app(CreateCareRecord::class)->handle($staffA, [
            'tree_id' => $tree->id,
            'plan_id' => null,
            'performed_on' => '2026-11-10',
            'action' => 'Realisasi milik staffA.',
            'photo' => null,
        ]);

        // Scope forPerformer: staffA lihat recordnya, staffB tidak
        $visibleToA = CareRecord::query()->forPerformer($staffA)->pluck('id');
        $visibleToB = CareRecord::query()->forPerformer($staffB)->pluck('id');

        $this->assertContains($record->id, $visibleToA->all());
        $this->assertNotContains($record->id, $visibleToB->all());
    }

    public function test_care_record_list_separates_tree_filter_options_from_performer_scope(): void
    {
        $staffA = $this->fieldStaff();
        $staffB = $this->fieldStaff();
        $sharedTree = $this->createTree('PH-050');
        $otherTree = $this->createTree('PH-051');
        $this->createAssignment($staffA, $sharedTree);
        $this->createAssignment($staffB, $sharedTree);
        $this->createAssignment($staffA, $otherTree);

        $recordA = CareRecord::query()->create([
            'tree_id' => $sharedTree->id,
            'performed_by' => $staffA->id,
            'performed_on' => '2026-11-10',
            'action' => 'Penyiraman oleh petugas A.',
            'status' => 'draft',
        ]);
        $recordB = CareRecord::query()->create([
            'tree_id' => $sharedTree->id,
            'performed_by' => $staffB->id,
            'performed_on' => '2026-11-11',
            'action' => 'Penyiraman oleh petugas B.',
            'status' => 'draft',
        ]);

        $this->openFieldStaffPanelAs($staffB);

        $list = Livewire::test(ListCareRecords::class)
            ->filterTable('tree_id', $sharedTree->id)
            ->assertCanSeeTableRecords([$recordB])
            ->assertCanNotSeeTableRecords([$recordA]);

        $options = $list->instance()->getTable()->getFilter('tree_id')->getOptions();
        $this->assertArrayHasKey($sharedTree->id, $options);
        $this->assertArrayNotHasKey($otherTree->id, $options);
    }

    public function test_manager_cannot_see_field_staff_records_on_petugas_panel(): void
    {
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $manager = $this->manager();
        $tree = $this->createTree('PH-060');
        $this->createAssignment($staff, $tree);

        $record = CareRecord::query()->create([
            'tree_id' => $tree->id,
            'performed_by' => $staff->id,
            'performed_on' => '2026-11-10',
            'action' => 'Pemangkasan.',
            'status' => 'draft',
        ]);

        // Manager tidak boleh akses panel /petugas
        $this->actingAs($manager)
            ->get('/petugas/care-records')
            ->assertForbidden();
    }

    public function test_field_staff_cannot_access_manager_panel(): void
    {
        $staff = $this->fieldStaff();

        $this->actingAs($staff)
            ->get('/app/care-plans')
            ->assertForbidden();
    }

    public function test_status_cannot_be_overridden_via_input(): void
    {
        // Regresi: petugas tidak boleh melewati verifikasi dengan mengirim status palsu.
        // Meski 'status' => 'verified' dikirim di attributes, record harus tetap 'submitted'.
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-070');
        $this->createAssignment($staff, $tree);

        foreach (['verified', 'returned', 'draft'] as $fakeStatus) {
            $record = app(CreateCareRecord::class)->handle($staff, [
                'tree_id' => $tree->id,
                'plan_id' => null,
                'performed_on' => '2026-11-18',
                'action' => "Percobaan status palsu: {$fakeStatus}.",
                'photo' => null,
                'status' => $fakeStatus, // input palsu — harus diabaikan
            ]);

            $this->assertSame(
                'submitted',
                $record->status,
                "Record seharusnya berstatus 'submitted', bukan '{$fakeStatus}'."
            );

            $this->assertDatabaseHas('care_records', [
                'id' => $record->id,
                'status' => 'submitted',
            ]);

            $record->forceDelete();
        }
    }

    public function test_livewire_form_uploads_valid_png_photo_to_private_disk_and_rejects_invalid_format_or_size(): void
    {
        Storage::fake('private');

        $staff = $this->fieldStaff();
        $tree = $this->createTree('PH-071');
        $this->createAssignment($staff, $tree);
        $this->openFieldStaffPanelAs($staff);

        // 1. Unggah PNG valid melalui form Livewire
        $validPng = UploadedFile::fake()->create('bukti-valid.png', 150, 'image/png');

        Livewire::test(CreateCareRecordPage::class)
            ->fillForm([
                'tree_id' => $tree->id,
                'performed_on' => now()->toDateString(),
                'action' => 'Penyiraman pagi dengan bukti foto PNG.',
                'photo' => $validPng,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $record = CareRecord::query()->where('tree_id', $tree->id)->firstOrFail();
        $this->assertNotNull($record->photo_path);
        $this->assertStringStartsWith('care-records/photos/', $record->photo_path);
        Storage::disk('private')->assertExists($record->photo_path);

        // 2. Format PDF ditolak pada form Livewire
        $invalidPdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        Livewire::test(CreateCareRecordPage::class)
            ->fillForm([
                'tree_id' => $tree->id,
                'performed_on' => now()->toDateString(),
                'action' => 'Percobaan unggah PDF.',
                'photo' => $invalidPdf,
            ])
            ->call('create')
            ->assertHasFormErrors(['photo']);

        // 3. Ukuran > 5 MB ditolak pada form Livewire
        $oversizedImage = UploadedFile::fake()->create('terlalu-besar.jpg', 6000, 'image/jpeg');

        Livewire::test(CreateCareRecordPage::class)
            ->fillForm([
                'tree_id' => $tree->id,
                'performed_on' => now()->toDateString(),
                'action' => 'Percobaan unggah melebihi batas 5 MB.',
                'photo' => $oversizedImage,
            ])
            ->call('create')
            ->assertHasFormErrors(['photo']);
    }

    public function test_private_photo_download_enforces_authorization_and_prevents_path_reuse(): void
    {
        Storage::fake('private');

        $owner = $this->fieldStaff();
        $otherStaff = $this->fieldStaff();
        $manager = $this->manager();
        $citizen = User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);

        $treeA = $this->createTree('PH-072A');
        $treeB = $this->createTree('PH-072B');
        $this->createAssignment($owner, $treeA);
        $this->createAssignment($otherStaff, $treeB);

        $record = app(CreateCareRecord::class)->handle($owner, [
            'tree_id' => $treeA->id,
            'performed_on' => now()->toDateString(),
            'action' => 'Pemupukan dengan bukti privat.',
            'photo' => UploadedFile::fake()->create('privat.webp', 150, 'image/webp'),
        ]);

        $url = route('care-records.photo', $record);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($otherStaff)->get($url)->assertForbidden();
        $this->actingAs($citizen)->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($manager)->get($url)->assertOk()->assertDownload();

        $preview = $url.'?preview=1';
        $this->actingAs($otherStaff)->get($preview)->assertForbidden();
        $this->actingAs($citizen)->get($preview)->assertForbidden();
        $disk = Storage::disk('private');
        $disk->put($record->photo_path, '<html>Not an image</html>');
        $this->actingAs($manager)->get($preview)->assertStatus(415);
        $png = file_get_contents(database_path('seeders/review-example.png'));
        $disk->put($record->photo_path, $png);
        $response = $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame($png, $response->streamedContent());
        $this->actingAs($owner)->get($preview)->assertOk();

        // Petugas lain tidak boleh memakai ulang path foto milik owner
        $this->expectException(ValidationException::class);

        app(CreateCareRecord::class)->handle($otherStaff, [
            'tree_id' => $treeB->id,
            'performed_on' => now()->toDateString(),
            'action' => 'Mencoba memakai ulang foto petugas lain.',
            'photo' => $record->photo_path,
        ]);
    }
}
