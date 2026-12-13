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

    public function test_opening_new_semester_deletes_clients_and_opens_a_new_period(): void
    {
        $admin = $this->admin();
        $this->client('081200000001');
        $this->client('081200000002');
        $oldPeriodId = Period::activeId();

        $this->asAdmin($admin)->post('/admin/semester/open', [
            'label' => '2026/2027 Genap',
            'confirm' => 'HAPUS SEMUA CLIENT',
        ])->assertRedirect(route('admin.semester.index'))->assertSessionHasNoErrors();

        Period::flushActive();

        // New active period opened, old one archived.
        $new = Period::active();
        $this->assertNotNull($new);
        $this->assertSame('2026/2027 Genap', $new->label);
        $this->assertNotSame($oldPeriodId, $new->id);
        $this->assertNotNull(Period::find($oldPeriodId)->closed_at);

        // All clients are gone, along with their academic data.
        $this->assertSame(0, User::where('role', 'client')->count());
        $this->assertSame(0, ClientCourse::withoutGlobalScope(ActivePeriodScope::class)->count());
        $this->assertSame(0, ClientProfile::count());

        // Admin is untouched.
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'approved', 'role' => 'admin']);
    }

    public function test_purge_clients_deletes_clients_without_opening_a_period(): void
    {
        $admin = $this->admin();
        $this->client('081200000003');
        $periodsBefore = Period::count();

        $this->asAdmin($admin)->post('/admin/semester/purge-clients', [
            'confirm' => 'HAPUS SEMUA CLIENT',
        ])->assertRedirect(route('admin.semester.index'))->assertSessionHasNoErrors();

        $this->assertSame(0, User::where('role', 'client')->count());
        $this->assertSame($periodsBefore, Period::count()); // no new period
    }

    public function test_destructive_actions_require_exact_confirmation_phrase(): void
    {
        $admin = $this->admin();
        $client = $this->client('081200000004');

        $this->asAdmin($admin)->post('/admin/semester/open', [
            'label' => '2026/2027 Genap', 'confirm' => 'hapus',
        ])->assertSessionHasErrors('confirm');
        $this->asAdmin($admin)->post('/admin/semester/purge-clients', [
            'confirm' => 'oops',
        ])->assertSessionHasErrors('confirm');

        // Nothing changed.
        $this->assertDatabaseHas('users', ['id' => $client->id, 'role' => 'client']);
        $this->assertSame(1, Period::count());
    }

    public function test_semester_actions_are_admin_only(): void
    {
        $client = $this->client('081200000005');
        $this->actingAs($client)->get('/admin/semester')->assertForbidden();
        $this->actingAs($client)->post('/admin/semester/purge-clients', ['confirm' => 'HAPUS SEMUA CLIENT'])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $client->id, 'role' => 'client']);
    }

    public function test_semester_is_owner_only_not_every_admin(): void
    {
        $owner = $this->admin(); // first admin = owner
        $other = User::create(['name' => 'Admin 2', 'nomor_hp' => '081200000077', 'role' => 'admin', 'status' => 'approved', 'password' => self::PASSWORD]);
        $this->client('081200000006');

        $this->assertTrue($owner->isOwner());
        $this->assertFalse($other->fresh()->isOwner());

        // A second admin cannot see or trigger the semester tools.
        $this->asAdmin($other)->get('/admin/semester')->assertForbidden();
        $this->asAdmin($other)->post('/admin/semester/open', ['label' => 'X', 'confirm' => 'HAPUS SEMUA CLIENT'])->assertForbidden();
        $this->asAdmin($other)->post('/admin/semester/purge-clients', ['confirm' => 'HAPUS SEMUA CLIENT'])->assertForbidden();
        $this->assertSame(1, User::where('role', 'client')->count()); // nothing deleted

        // The owner still can.
        $this->asAdmin($owner)->get('/admin/semester')->assertOk();
    }
}
