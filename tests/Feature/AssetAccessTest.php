<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function customerFor(Tenant $tenant): User
    {
        return User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->withHeader('Accept-Language', 'de')->get('/login')->assertOk()->assertSee('Anmelden');
    }

    public function test_admin_can_create_asset(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('assets.store'), [
                'tenant_id' => $tenant->id,
                'name' => 'Notebook Testgerät',
                'status' => 'in_use',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assets', [
            'tenant_id' => $tenant->id,
            'name' => 'Notebook Testgerät',
            'status' => 'in_use',
        ]);
    }

    public function test_customer_cannot_reach_create_form(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->customerFor($tenant))
            ->get(route('assets.create'))
            ->assertForbidden();
    }

    public function test_customer_cannot_view_foreign_tenant_asset(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $assetB = Asset::factory()->create(['tenant_id' => $tenantB->id]);

        $this->actingAs($this->customerFor($tenantA))
            ->get(route('assets.show', $assetB->public_id))
            ->assertNotFound();
    }

    public function test_customer_sees_only_own_assets_in_list(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $own = Asset::factory()->create(['tenant_id' => $tenantA->id, 'name' => 'Eigenes Gerät']);
        $foreign = Asset::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Fremdes Gerät']);

        $this->actingAs($this->customerFor($tenantA))
            ->get(route('assets.index'))
            ->assertOk()
            ->assertSee('Eigenes Gerät')
            ->assertDontSee('Fremdes Gerät');
    }
}
