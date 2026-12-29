<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\UserCryptoKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sicher-Genug-2026!';

    /** Gültige Formulardaten – eine Ablehnung liegt also nie an der Validierung. */
    private function formData(array $data = []): array
    {
        return $data + [
            'name' => 'Neu', 'email' => 'neu@example.test', 'role' => User::ROLE_ADMIN,
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ];
    }

    public function test_guest_is_sent_to_login(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());

        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->post(route('users.store'), $this->formData())->assertRedirect(route('login'));
        $this->put(route('users.update', $user), $this->formData())->assertRedirect(route('login'));
        $this->delete(route('users.destroy', $user))->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => User::ROLE_CUSTOMER]);
    }

    public function test_only_global_admins_manage_users_and_tenants(): void
    {
        $tenant = Tenant::factory()->create();
        $target = $this->customerFor($tenant);

        foreach ([$this->customerFor($tenant, ...array_keys(User::PERMISSIONS)), $this->tenantAdminFor($tenant)] as $user) {
            $this->actingAs($user);

            $this->get(route('users.index'))->assertForbidden();
            $this->get(route('users.create'))->assertForbidden();
            $this->post(route('users.store'), $this->formData())->assertForbidden();
            $this->get(route('users.edit', $target))->assertForbidden();
            $this->put(route('users.update', $target), $this->formData())->assertForbidden();
            $this->delete(route('users.destroy', $target))->assertForbidden();
            // Sich selbst zum Administrator machen
            $this->put(route('users.update', $user), $this->formData())->assertForbidden();

            $this->get(route('tenants.index'))->assertForbidden();
            $this->get(route('tenants.show', $tenant))->assertForbidden();
            $this->delete(route('tenants.destroy', $tenant))->assertForbidden();
            $this->get(route('system.status'))->assertForbidden();
        }

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseMissing('users', ['role' => User::ROLE_ADMIN]);
    }

    public function test_settings_do_not_change_role_tenant_or_permissions(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->customerFor($tenant);

        $this->actingAs($user)->put(route('settings.update'), [
            'label_dpi' => '', 'label_format' => '', 'default_asset_status' => '', 'locale' => 'en',
            'role' => User::ROLE_ADMIN, 'tenant_id' => Tenant::factory()->create()->id, 'may_manage_assets' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'locale' => 'en',
            'role' => User::ROLE_CUSTOMER, 'tenant_id' => $tenant->id, 'may_manage_assets' => false,
        ]);
    }

    public function test_admin_can_create_users_with_permissions(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->admin())->post(route('users.store'), $this->formData([
            'role' => User::ROLE_CUSTOMER, 'tenant_id' => $tenant->id, 'may_print_labels' => 1,
        ]))->assertRedirect(route('users.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'neu@example.test', 'tenant_id' => $tenant->id,
            'may_print_labels' => true, 'may_manage_assets' => false,
        ]);
    }

    public function test_last_admin_can_be_neither_deleted_nor_demoted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->delete(route('users.destroy', $admin))->assertSessionHas('error');
        $this->put(route('users.update', $admin), $this->formData([
            'role' => User::ROLE_CUSTOMER, 'tenant_id' => Tenant::factory()->create()->id,
        ]))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => User::ROLE_ADMIN]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());
        $data = ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->actingAs($user);

        $this->put(route('settings.password'), $data + ['current_password' => 'falsch'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put(route('settings.password'), $data + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_tenant_login_page_accepts_only_its_own_users(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->customerFor($tenant);
        $credentials = ['email' => $user->email, 'password' => 'password'];

        $this->post(route('login.tenant.store', Tenant::factory()->create()), $credentials)
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.tenant.store', $tenant), $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_by_an_admin_discards_only_the_key_that_no_longer_fits(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());
        $key = ['wrapped_master_key' => 'x', 'kdf_salt' => 'x', 'kdf_iterations' => 600000, 'kdf_algo' => 'PBKDF2-SHA256', 'scheme_version' => 1];
        UserCryptoKey::create(['user_id' => $user->id] + $key);
        $data = ['name' => 'Umbenannt', 'email' => $user->email, 'role' => $user->role, 'tenant_id' => $user->tenant_id];

        $this->actingAs($this->admin())->put(route('users.update', $user), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('user_crypto_keys', 1);

        $this->put(route('users.update', $user), $data + [
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('user_crypto_keys', 0);

        // Danach ist der Benutzer wieder handlungsfähig.
        $this->flushSession();
        $this->actingAs($user->fresh())->postJson(route('crypto.key.store'), $key)->assertCreated();
    }

    public function test_settings_accept_missing_fields(): void
    {
        $this->actingAs($this->admin())->put(route('settings.update'), ['locale' => 'en'])
            ->assertRedirect(route('settings.edit'))->assertSessionHasNoErrors();

        $this->assertSame('en', User::first()->locale);
    }
}
