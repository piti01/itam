<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAccessTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_devices_are_always_created_for_the_own_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $foreign = Tenant::factory()->create(['name' => 'Fremder Mandant']);

        $this->actingAs($this->customerFor($tenant, 'may_manage_assets'));

        $this->get(route('assets.create'))->assertOk()->assertSee($tenant->name)->assertDontSee('Fremder Mandant');
        $this->post(route('assets.store'), ['tenant_id' => $foreign->id, 'name' => 'Notebook', 'status' => 'in_use'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assets', ['name' => 'Notebook', 'tenant_id' => $tenant->id]);
        $this->assertDatabaseMissing('assets', ['tenant_id' => $foreign->id]);
    }

    public function test_only_admins_delete_devices_and_only_of_their_own_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $own = Asset::factory()->create(['tenant_id' => $tenant->id]);
        $foreign = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $this->actingAs($this->customerFor($tenant, 'may_manage_assets'))
            ->delete(route('assets.destroy', $own))->assertForbidden();
        $this->assertModelExists($own);

        $this->actingAs($this->tenantAdminFor($tenant));
        $this->delete(route('assets.destroy', $foreign))->assertNotFound();
        $this->assertModelExists($foreign);
        $this->delete(route('assets.destroy', $own))->assertRedirect(route('assets.index'));
        $this->assertModelMissing($own);

        $this->actingAs($this->admin())->delete(route('assets.destroy', $foreign))->assertRedirect(route('assets.index'));
        $this->assertModelMissing($foreign);
    }
}
