<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabelAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> alle Etiketten-Adressen für dieses Gerät */
    private function urlsFor(Asset $asset): array
    {
        return [
            route('labels.index'),
            route('labels.sheet', ['ids' => $asset->id]),
            route('labels.zpl', ['ids' => $asset->id]),
            route('labels.single', $asset),
        ];
    }

    public function test_guest_is_sent_to_login(): void
    {
        $asset = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        foreach ($this->urlsFor($asset) as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_customer_without_permission_cannot_print(): void
    {
        $tenant = Tenant::factory()->create();
        $asset = Asset::factory()->create(['tenant_id' => $tenant->id]);

        // Die anderen Einzelrechte dürfen den Druck nicht freischalten.
        $this->actingAs($this->customerFor($tenant, 'may_manage_assets', 'may_manage_support'));

        foreach ($this->urlsFor($asset) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_customer_with_permission_and_tenant_admin_can_print_own_labels(): void
    {
        $tenant = Tenant::factory()->create();
        $asset = Asset::factory()->create(['tenant_id' => $tenant->id]);

        foreach ([$this->customerFor($tenant, 'may_print_labels'), $this->tenantAdminFor($tenant)] as $user) {
            $this->actingAs($user);

            foreach ($this->urlsFor($asset) as $url) {
                $this->get($url)->assertOk()->assertSee($asset->asset_tag);
            }
        }
    }

    public function test_foreign_devices_are_never_printed(): void
    {
        $tenant = Tenant::factory()->create();
        $own = Asset::factory()->create(['tenant_id' => $tenant->id]);
        $foreign = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $this->actingAs($this->customerFor($tenant, 'may_print_labels'));

        $this->get(route('labels.index'))->assertOk()->assertDontSee($foreign->asset_tag);
        $this->get(route('labels.single', $foreign))->assertNotFound();

        foreach (['labels.sheet', 'labels.zpl'] as $route) {
            $this->get(route($route, ['ids' => $foreign->id]))->assertNotFound();
            // Gemischte Auswahl: Nur das eigene Gerät kommt aufs Etikett.
            $this->get(route($route, ['ids' => "$own->id,$foreign->id"]))
                ->assertOk()
                ->assertSee($own->asset_tag)
                ->assertDontSee($foreign->asset_tag);
        }
    }
}
