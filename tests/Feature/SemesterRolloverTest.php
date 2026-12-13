<?php

namespace Tests\Feature;

use App\Models\ClientCourse;
use App\Models\ClientProfile;
use App\Models\Period;
use App\Models\Scopes\ActivePeriodScope;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterRolloverTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SemesterTest123!';

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'nomor_hp' => '081200000099', 'role' => 'admin', 'status' => 'approved', 'password' => self::PASSWORD]);
    }

    private function client(string $hp): User
    {
        $user = User::create(['name' => 'Client '.$hp, 'nomor_hp' => $hp, 'role' => 'client', 'status' => 'approved', 'password' => self::PASSWORD]);
        ClientProfile::create(['user_id' => $user->id, 'is_onboarding_completed' => true]);
        ClientCourse::create(['user_id' => $user->id, 'course_name' => 'Kalkulus', 'course_code' => 'MK01']);
        return $user;
    }

    private function asAdmin(User $admin): static
    {
        return $this->actingAs($admin)->withSession(['password_hash_web' => $admin->password]);
    }

    public function test_opening_new_semester_archives_data_and_resets_only_clients(): void
    {
        $admin = $this->admin();
        $client = $this->client('081200000001');
        $oldPeriodId = Period::activeId();

        $this->assertSame(1, ClientCourse::count()); // visible in the active period

        $this->asAdmin($admin)->post('/admin/semester/open', [
            'label' => '2026/2027 Genap',
            'confirm' => 'BUKA SEMESTER BARU',
        ])->assertRedirect(route('admin.semester.index'))->assertSessionHasNoErrors();

        Period::flushActive();

        // New active period opened, old one archived (closed).
        $newPeriod = Period::active();
        $this->assertNotNull($newPeriod);
        $this->assertSame('2026/2027 Genap', $newPeriod->label);
        $this->assertNotSame($oldPeriodId, $newPeriod->id);
        $this->assertNotNull(Period::find($oldPeriodId)->closed_at);

        // Client must re-register & re-pay.
        $client->refresh();
        $this->assertSame('pending_payment', $client->status);
        $this->assertFalse((bool) $client->profile->is_onboarding_completed);

        // Admin is untouched.
        $admin->refresh();
        $this->assertSame('approved', $admin->status);

        // Old course is archived: hidden from the active period, but still in the database.
        $this->assertSame(0, ClientCourse::count());
        $this->assertSame(1, ClientCourse::withoutGlobalScope(ActivePeriodScope::class)->count());
    }

    public function test_opening_requires_exact_confirmation_phrase(): void
    {
        $admin = $this->admin();
        $client = $this->client('081200000002');

        $this->asAdmin($admin)->post('/admin/semester/open', [
            'label' => '2026/2027 Genap',
            'confirm' => 'buka',
        ])->assertSessionHasErrors('confirm');

        // Nothing changed.
        $this->assertSame('approved', $client->fresh()->status);
        $this->assertSame(1, Period::count());
    }

    public function test_admin_can_view_archived_period_after_reset(): void
    {
        $admin = $this->admin();
        $client = $this->client('081200000004'); // creates course "Kalkulus" in the active period
        $oldPeriodId = Period::activeId();

        $this->asAdmin($admin)->post('/admin/semester/open', [
            'label' => '2026/2027 Genap',
            'confirm' => 'BUKA SEMESTER BARU',
        ])->assertRedirect();
        Period::flushActive();

        // The new active period has no courses yet.
        $this->asAdmin($admin)->get('/admin/semester/'.Period::activeId())->assertOk()->assertDontSee('Kalkulus');

        // The archived period still shows last semester's data to the admin (read-only).
        $this->asAdmin($admin)->get('/admin/semester/'.$oldPeriodId)
            ->assertOk()->assertSee('Kalkulus')->assertSee($client->name);
    }

    public function test_semester_page_is_admin_only(): void
    {
        $client = $this->client('081200000003');
        $this->actingAs($client)->get('/admin/semester')->assertForbidden();
    }
}
