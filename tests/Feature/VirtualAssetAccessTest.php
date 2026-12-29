<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use App\Models\VirtualAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VirtualAssetAccessTest extends TestCase
{
    use RefreshDatabase;

    private function licenseFor(Tenant $tenant, array $data = []): VirtualAsset
    {
        return VirtualAsset::create($data + [
            'tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'Lizenz', 'status' => 'active',
        ]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $license = $this->licenseFor(Tenant::factory()->create());

        $this->get(route('virtual-assets.index'))->assertRedirect(route('login'));
        $this->get(route('virtual-assets.show', $license))->assertRedirect(route('login'));
        $this->post(route('virtual-assets.store'))->assertRedirect(route('login'));
        $this->delete(route('virtual-assets.destroy', $license))->assertRedirect(route('login'));

        $this->assertModelExists($license);
    }

    public function test_customer_sees_only_own_virtual_assets(): void
    {
        $tenant = Tenant::factory()->create();
        $own = $this->licenseFor($tenant, ['name' => 'Eigene Lizenz']);
        $foreign = $this->licenseFor(Tenant::factory()->create(), ['name' => 'Fremde Lizenz']);

        $this->actingAs($this->customerFor($tenant));

        $this->get(route('virtual-assets.index'))->assertOk()->assertSee('Eigene Lizenz')->assertDontSee('Fremde Lizenz');
        $this->get(route('virtual-assets.index', ['q' => 'Fremde']))->assertOk()->assertDontSee($foreign->public_id);
        $this->get(route('virtual-assets.show', $own))->assertOk()->assertSee('Eigene Lizenz');
        $this->get(route('virtual-assets.show', $foreign))->assertNotFound();
    }

    public function test_customer_cannot_change_virtual_assets(): void
    {
        $tenant = Tenant::factory()->create();
        $license = $this->licenseFor($tenant);

        $this->actingAs($this->customerFor($tenant));

        $this->get(route('virtual-assets.create'))->assertForbidden();
        $this->post(route('virtual-assets.store'), ['name' => 'Neu'])->assertForbidden();
        $this->get(route('virtual-assets.edit', $license))->assertForbidden();
        $this->put(route('virtual-assets.update', $license), ['name' => 'Geändert'])->assertForbidden();
        $this->delete(route('virtual-assets.destroy', $license))->assertForbidden();

        $this->assertDatabaseCount('virtual_assets', 1);
        $this->assertDatabaseHas('virtual_assets', ['id' => $license->id, 'name' => 'Lizenz']);
    }

    public function test_tenant_admin_cannot_touch_foreign_virtual_assets(): void
    {
        $foreign = $this->licenseFor(Tenant::factory()->create());

        $this->actingAs($this->tenantAdminFor(Tenant::factory()->create()));

        $this->get(route('virtual-assets.edit', $foreign))->assertNotFound();
        $this->put(route('virtual-assets.update', $foreign), ['name' => 'X'])->assertNotFound();
        $this->delete(route('virtual-assets.destroy', $foreign))->assertNotFound();

        $this->assertDatabaseHas('virtual_assets', ['id' => $foreign->id, 'name' => 'Lizenz']);
    }

    public function test_admin_can_link_only_devices_of_the_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $own = Asset::factory()->create(['tenant_id' => $tenant->id]);
        $foreign = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $data = ['tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'Office', 'status' => 'active'];

        $this->actingAs($this->admin());

        $this->post(route('virtual-assets.store'), $data + ['asset_ids' => [$foreign->id]])
            ->assertSessionHasErrors('asset_ids.0');
        $this->assertDatabaseCount('virtual_assets', 0);

        $this->post(route('virtual-assets.store'), $data + ['asset_ids' => [$own->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('asset_virtual_asset', ['asset_id' => $own->id]);
    }

    public function test_managers_maintain_virtual_assets_of_their_own_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $foreign = Tenant::factory()->create(['name' => 'Fremder Mandant']);

        foreach ([$this->tenantAdminFor($tenant), $this->customerFor($tenant, 'may_manage_assets')] as $user) {
            $this->actingAs($user);

            $this->get(route('virtual-assets.create'))
                ->assertOk()->assertSee($tenant->name)->assertDontSee('Fremder Mandant');

            // Ein fremder Mandant im Formular bleibt wirkungslos.
            $this->post(route('virtual-assets.store'), [
                'tenant_id' => $foreign->id, 'type' => 'software', 'name' => "Von $user->id", 'status' => 'active',
            ])->assertSessionHasNoErrors();
            $license = VirtualAsset::withoutTenantScope()->where('name', "Von $user->id")->sole();
            $this->assertSame($tenant->id, $license->tenant_id);

            $this->get(route('virtual-assets.edit', $license))->assertOk();
            $this->put(route('virtual-assets.update', $license), [
                'tenant_id' => $foreign->id, 'type' => 'software', 'name' => 'Geändert', 'status' => 'active',
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('virtual_assets', [
                'id' => $license->id, 'name' => 'Geändert', 'tenant_id' => $tenant->id,
            ]);
        }
    }

    public function test_only_admins_delete_virtual_assets(): void
    {
        $tenant = Tenant::factory()->create();
        $license = $this->licenseFor($tenant);

        $this->actingAs($this->customerFor($tenant, 'may_manage_assets'))
            ->delete(route('virtual-assets.destroy', $license))->assertForbidden();
        $this->assertModelExists($license);

        $this->actingAs($this->tenantAdminFor($tenant))
            ->delete(route('virtual-assets.destroy', $license))->assertRedirect(route('virtual-assets.index'));
        $this->assertModelMissing($license);
    }

    public function test_managers_cannot_link_foreign_devices(): void
    {
        $tenant = Tenant::factory()->create();
        $foreign = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        // Auch dann nicht, wenn der fremde Mandant im Formular steht.
        $this->actingAs($this->tenantAdminFor($tenant))->post(route('virtual-assets.store'), [
            'tenant_id' => $foreign->tenant_id, 'type' => 'software', 'name' => 'Office', 'status' => 'active',
            'asset_ids' => [$foreign->id],
        ])->assertSessionHasErrors('asset_ids.0');

        $this->assertDatabaseCount('virtual_assets', 0);
    }
}
