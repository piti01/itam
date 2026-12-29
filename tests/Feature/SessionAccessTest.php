<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Wann eine Anmeldung gelingt und wann eine laufende Sitzung endet. */
class SessionAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sicher-Genug-2026!';

    /** Echte Anmeldung statt actingAs(), damit die Sitzung wie im Browser entsteht. */
    private function login(User $user, array $data = [])
    {
        return $this->post(route('login'), $data + ['email' => $user->email, 'password' => 'password']);
    }

    /** Nächste Anfrage derselben Sitzung; der Benutzer wird dabei neu geladen. */
    private function visitDashboard()
    {
        $this->app['auth']->forgetGuards();

        return $this->get(route('dashboard'));
    }

    public function test_session_ends_when_the_password_was_changed_elsewhere(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());
        $this->login($user);
        $this->visitDashboard()->assertOk();

        $user->update(['password' => self::PASSWORD]);

        $this->visitDashboard()->assertRedirect(route('login'));
    }

    public function test_own_session_survives_the_password_change(): void
    {
        $this->login($this->customerFor(Tenant::factory()->create()));

        $this->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertSessionHasNoErrors();

        $this->visitDashboard()->assertOk();
    }

    public function test_users_of_inactive_tenants_cannot_sign_in(): void
    {
        $tenant = Tenant::factory()->create(['is_active' => false]);
        $user = $this->customerFor($tenant);

        $this->login($user)->assertSessionHasErrors('email');
        $this->post(route('login.tenant.store', $tenant), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $tenant->update(['is_active' => true]);
        $this->login($user)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivating_a_tenant_ends_running_sessions(): void
    {
        $tenant = Tenant::factory()->create();
        $this->login($this->tenantAdminFor($tenant), ['remember' => 1]);
        $this->visitDashboard()->assertOk();

        $tenant->update(['is_active' => false]);

        $this->visitDashboard()->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
        $this->assertGuest();
    }

    public function test_global_admin_can_sign_in_without_a_tenant(): void
    {
        $this->login($this->admin())->assertRedirect(route('dashboard'));
        $this->visitDashboard()->assertOk();
    }
}
