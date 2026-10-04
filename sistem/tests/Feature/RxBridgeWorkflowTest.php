<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Medicine;
use App\Models\MedicineQuota;
use App\Models\QuotaRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RxBridgeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_login_redirects_to_role_dashboard_and_protects_other_roles(): void
    {
        $prescriber = $this->user(UserRole::Prescriber);
        $this->post(route('login.store'), [
            'identifier' => $prescriber->login_id,
            'password' => 'secret-password',
        ])->assertRedirect('/dashboard-pemohon');

        $this->get(route('dis.dashboard'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_application_moves_through_approval_procurement_and_dispensing(): void
    {
        $prescriber = $this->user(UserRole::Prescriber, 'Perubatan');
        $dis = $this->user(UserRole::Dis, 'Farmasi');
        $kpf = $this->user(UserRole::Kpf, 'Farmasi');
        $ufl = $this->user(UserRole::Ufl, 'Farmasi');
        $counter = $this->user(UserRole::OpIp, 'Farmasi');
        $medicine = Medicine::query()->create([
            'name' => 'Test medicine',
            'department' => 'Perubatan',
            'monthly_cost' => 20,
            'patient_limit' => 2,
        ]);
        MedicineQuota::query()->create([
            'medicine_id' => $medicine->id,
            'department' => 'Perubatan',
            'total_quantity' => 2,
            'used_quantity' => 0,
        ]);

        $this->actingAs($prescriber)->post(route('applicant.applications.store'), [
            'patient_name' => 'Test Patient',
            'patient_identifier' => 'RN-100',
            'ward' => 'Perubatan',
            'patient_age' => 50,
            'diagnosis' => 'Test diagnosis',
            'patient_phone' => '0123456789',
            'needed_at' => now()->addDays(5)->toDateString(),
            'medicine_id' => $medicine->id,
            'duration' => '1 Bulan',
            'justification' => 'Rawatan diperlukan.',
            'specialist_attested' => '1',
            'department_head_attested' => '1',
        ])->assertRedirect(route('applicant.dashboard'));

        $application = Application::query()->firstOrFail();
        $this->assertSame(ApplicationStatus::PendingDis, $application->status);
        $this->actingAs($dis)->post(route('dis.applications.decide', $application), [
            'decision' => 'support',
            'comment' => 'Disokong.',
            'monthly_cost' => 20,
        ])->assertSessionHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::PendingKpf, $application->status);
        $this->actingAs($kpf)->post(route('kpf.applications.decide', $application), [
            'decision' => 'approve',
            'comment' => 'Diluluskan.',
        ])->assertSessionHasNoErrors();
        $application->refresh();
        $this->assertSame(ApplicationStatus::AwaitingPurchaseOrder, $application->status);
        $this->assertSame(3, $application->events()->count());
        $this->assertSame(1, MedicineQuota::query()->firstOrFail()->used_quantity);

        $this->actingAs($ufl)->post(route('ufl.purchase-orders.store', $application), [
            'po_number' => 'PO-TEST-001',
            'notes' => 'Pesanan dibuat.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(ApplicationStatus::ReadyForDispensing, $application->fresh()->status);

        $this->actingAs($counter)->post(route('op-ip.dispensations.store', $application), [
            'quantity' => '30 tablet',
            'patient_verified' => '1',
            'medicine_verified' => '1',
            'counselled' => '1',
            'recipient' => 'Pesakit Sendiri',
            'next_supply_at' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Dispensed, $application->status);
        $this->assertDatabaseHas('dispensations', ['application_id' => $application->id, 'quantity' => '30 tablet']);
        $this->assertDatabaseHas('application_events', ['application_id' => $application->id, 'action' => 'dispensed']);
    }

    public function test_public_status_search_requires_exact_identifier_and_returns_real_status(): void
    {
        $applicant = $this->user(UserRole::Prescriber);
        $medicine = Medicine::query()->create(['name' => 'Public test medicine', 'department' => 'Perubatan']);
        $application = Application::query()->create([
            'applicant_id' => $applicant->id,
            'medicine_id' => $medicine->id,
            'patient_name' => 'Public Patient',
            'patient_identifier' => 'RN-PUBLIC-9',
            'ward' => 'Perubatan',
            'patient_age' => 30,
            'diagnosis' => 'Condition',
            'patient_phone' => '0123456789',
            'needed_at' => now()->addDay()->toDateString(),
            'duration' => '1 Bulan',
            'justification' => 'Required.',
            'specialist_attested' => '1',
            'department_head_attested' => '1',
            'status' => ApplicationStatus::PendingDis,
            'submitted_at' => now(),
        ]);

        $this->post(route('status.search'), ['identifier' => 'RN-PUBLIC-9', 'phone_last4' => '6789'])
            ->assertOk()
            ->assertSee('Public Patient')
            ->assertSee('Menunggu saringan DIS')
            ->assertDontSee('0123456789');
        $this->post(route('status.search'), ['identifier' => '9', 'phone_last4' => '6789'])
            ->assertOk()
            ->assertSee('Tiada rekod dijumpai');
        $this->post(route('status.search'), ['identifier' => 'RN-PUBLIC-9', 'phone_last4' => '0000'])
            ->assertOk()
            ->assertSee('Tiada rekod dijumpai');
    }

    public function test_quota_full_prevents_final_approval(): void
    {
        $prescriber = $this->user(UserRole::Prescriber, 'Perubatan');
        $dis = $this->user(UserRole::Dis);
        $kpf = $this->user(UserRole::Kpf);
        $medicine = Medicine::query()->create(['name' => 'Full quota medicine', 'department' => 'Perubatan', 'patient_limit' => 1]);
        MedicineQuota::query()->create([
            'medicine_id' => $medicine->id,
            'department' => 'Perubatan',
            'total_quantity' => 1,
            'used_quantity' => 1,
        ]);
        $application = Application::query()->create([
            'applicant_id' => $prescriber->id,
            'medicine_id' => $medicine->id,
            'patient_name' => 'Quota patient',
            'patient_identifier' => 'RN-FULL',
            'ward' => 'Perubatan',
            'patient_age' => 40,
            'diagnosis' => 'Condition',
            'patient_phone' => '0123456789',
            'needed_at' => now()->addDay()->toDateString(),
            'duration' => '1 Bulan',
            'justification' => 'Required.',
            'status' => ApplicationStatus::PendingDis,
            'submitted_at' => now(),
        ]);

        $this->actingAs($dis)->post(route('dis.applications.decide', $application), [
            'decision' => 'support', 'comment' => 'Disokong.', 'monthly_cost' => 10,
        ])->assertSessionHasNoErrors();
        $this->actingAs($kpf)->post(route('kpf.applications.decide', $application), [
            'decision' => 'approve', 'comment' => 'Diluluskan.',
        ])->assertStatus(409);
        $this->assertSame(ApplicationStatus::PendingKpf, $application->fresh()->status);
        $this->assertSame(1, MedicineQuota::query()->firstOrFail()->used_quantity);
    }

    public function test_draft_is_persisted_and_can_be_submitted_later(): void
    {
        $prescriber = $this->user(UserRole::Prescriber);
        $medicine = Medicine::query()->create(['name' => 'Draft medicine', 'department' => 'Perubatan']);

        $draftResponse = $this->actingAs($prescriber)->postJson(route('applicant.drafts.store'), [
            'patient_name' => 'Draft patient',
            'patient_identifier' => 'RN-DRAFT',
            'medicine_id' => $medicine->id,
        ])->assertOk();
        $draftId = $draftResponse->json('draft_id');
        $this->assertDatabaseHas('applications', ['id' => $draftId, 'status' => ApplicationStatus::Draft->value]);
        $this->get(route('applicant.dashboard'))->assertOk()->assertSee('Draft patient');

        $this->post(route('applicant.applications.store'), [
            'draft_id' => $draftId,
            'patient_name' => 'Draft patient',
            'patient_identifier' => 'RN-DRAFT',
            'ward' => 'Perubatan',
            'patient_age' => 40,
            'diagnosis' => 'Condition',
            'patient_phone' => '0123456789',
            'needed_at' => now()->addDays(5)->toDateString(),
            'medicine_id' => $medicine->id,
            'duration' => '1 Bulan',
            'justification' => 'Required.',
            'specialist_attested' => '1',
            'department_head_attested' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('applications', ['id' => $draftId, 'status' => ApplicationStatus::PendingDis->value]);
    }

    public function test_quota_requests_are_reviewed_and_update_department_allowance(): void
    {
        $prescriber = $this->user(UserRole::Prescriber, 'Ortopedik');
        $ufl = $this->user(UserRole::Ufl, 'Farmasi');
        $medicine = Medicine::query()->create(['name' => 'Quota request medicine', 'department' => 'Ortopedik']);

        $this->actingAs($prescriber)->post(route('applicant.quotas.store'), [
            'medicine_id' => $medicine->id,
            'requested_quantity' => 12,
            'reason' => 'Keperluan pesakit baharu.',
            'requester_attested' => '1',
        ])->assertSessionHasNoErrors();
        $quotaRequest = QuotaRequest::query()->firstOrFail();

        $this->actingAs($ufl)->post(route('ufl.quotas.decide', $quotaRequest), [
            'decision' => 'approve',
            'review_comment' => 'Diluluskan.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medicine_quotas', [
            'medicine_id' => $medicine->id,
            'department' => 'Ortopedik',
            'total_quantity' => 12,
        ]);
        $this->assertSame('approved', $quotaRequest->fresh()->status);
    }

    public function test_role_dashboards_render_with_database_data(): void
    {
        $medicine = Medicine::query()->create(['name' => 'Dashboard medicine', 'department' => 'Perubatan']);
        $this->user(UserRole::Prescriber, 'Perubatan');
        $this->user(UserRole::Dis, 'Farmasi');
        $this->user(UserRole::Kpf, 'Farmasi');
        $director = $this->user(UserRole::Director, 'Pengurusan');
        $this->user(UserRole::Ufl, 'Farmasi');
        $this->user(UserRole::OpIp, 'Farmasi');
        $admin = $this->user(UserRole::Admin);

        $this->actingAs($director)->get(route('director.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('role', UserRole::Prescriber)->first())->get(route('applicant.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('role', UserRole::Dis)->first())->get(route('dis.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('role', UserRole::Kpf)->first())->get(route('kpf.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('role', UserRole::Ufl)->first())->get(route('ufl.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('role', UserRole::OpIp)->first())->get(route('op-ip.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('public.dashboard'))->assertOk()->assertSee($medicine->name);
    }

    public function test_administrator_can_create_staff_accounts(): void
    {
        $admin = $this->user(UserRole::Admin);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Pharmacist',
            'login_id' => 'new-pharmacist',
            'email' => 'new-pharmacist@rxbridge.test',
            'role' => UserRole::Dis->value,
            'department' => 'Farmasi',
            'password' => 'strong-secret-2026',
            'password_confirmation' => 'strong-secret-2026',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'login_id' => 'new-pharmacist',
            'role' => UserRole::Dis->value,
            'department' => 'Farmasi',
        ]);
    }

    public function test_retiree_card_is_only_available_to_reviewing_roles(): void
    {
        Storage::fake('local');
        $prescriber = $this->user(UserRole::Prescriber);
        $dis = $this->user(UserRole::Dis);
        $application = Application::query()->create([
            'applicant_id' => $prescriber->id,
            'patient_name' => 'Retiree patient',
            'patient_identifier' => 'RN-RETIREE',
            'is_retiree' => true,
            'retiree_card_path' => UploadedFile::fake()->create('retiree.jpg', 10, 'image/jpeg')->store('retiree-cards', 'local'),
        ]);

        $this->actingAs($prescriber)->get(route('dis.applications.retiree-card', $application))->assertForbidden();
        $this->actingAs($dis)->get(route('dis.applications.retiree-card', $application))->assertOk();
    }

    public function test_local_demo_seeder_is_repeatable(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 7);
        $this->assertDatabaseCount('medicines', 8);
        $this->assertDatabaseCount('applications', 5);
        $this->assertDatabaseCount('application_events', 5);
        $this->assertTrue(Hash::check('demo1234', User::query()->where('login_id', 'prescriber')->firstOrFail()->password));
    }

    public function test_administrator_can_open_read_only_staff_dashboards(): void
    {
        $this->seed();
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        foreach ([
            route('applicant.dashboard'),
            route('dis.dashboard'),
            route('kpf.dashboard'),
            route('director.dashboard'),
            route('ufl.dashboard'),
            route('op-ip.dashboard'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertDontSee('name="decision"');
        }

        $application = Application::query()->where('status', ApplicationStatus::PendingDis)->firstOrFail();
        $this->actingAs($admin)->post(route('dis.applications.decide', $application), [
            'decision' => 'support',
            'comment' => 'Disokong.',
            'monthly_cost' => 10,
        ])->assertForbidden();
    }

    private function user(UserRole $role, ?string $department = null): User
    {
        return User::factory()->create([
            'name' => ucfirst($role->value),
            'email' => $role->value.'@rxbridge.test',
            'login_id' => $role->value.'-login',
            'role' => $role,
            'department' => $department,
            'password' => Hash::make('secret-password'),
        ]);
    }
}
