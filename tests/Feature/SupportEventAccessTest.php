<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\SupportEvent;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Supporthistorie: pflegen mit Einzelrecht, löschen nur Administratoren, nie über Mandanten hinweg. */
class SupportEventAccessTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Asset $asset;

    private SupportEvent $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->asset = Asset::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->event = SupportEvent::create([
            'tenant_id' => $this->tenant->id, 'asset_id' => $this->asset->id, 'title' => 'Alt',
        ] + $this->formData());
    }

    private function formData(string $title = 'Neu'): array
    {
        return ['occurred_on' => '2026-01-15', 'type' => 'repair', 'title' => $title];
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->post(route('support-events.store', $this->asset), $this->formData())->assertRedirect(route('login'));
        $this->put(route('support-events.update', $this->event), $this->formData())->assertRedirect(route('login'));
        $this->delete(route('support-events.destroy', $this->event))->assertRedirect(route('login'));

        $this->assertDatabaseCount('support_events', 1);
    }

    public function test_customer_without_the_permission_is_rejected(): void
    {
        $this->actingAs($this->customerFor($this->tenant, 'may_print_labels', 'may_manage_assets'));

        $this->post(route('support-events.store', $this->asset), $this->formData())->assertForbidden();
        $this->put(route('support-events.update', $this->event), $this->formData())->assertForbidden();
        $this->delete(route('support-events.destroy', $this->event))->assertForbidden();

        $this->assertSame('Alt', $this->event->fresh()->title);
    }

    public function test_the_permission_allows_creating_and_editing_but_not_deleting(): void
    {
        $user = $this->customerFor($this->tenant, 'may_manage_support');
        $this->actingAs($user);

        $this->post(route('support-events.store', $this->asset), $this->formData())
            ->assertRedirect(route('assets.show', $this->asset));
        $this->assertDatabaseHas('support_events', [
            'title' => 'Neu', 'tenant_id' => $this->tenant->id, 'created_by' => $user->id,
        ]);

        $this->put(route('support-events.update', $this->event), $this->formData('Geändert'))->assertRedirect();
        $this->assertSame('Geändert', $this->event->fresh()->title);

        $this->delete(route('support-events.destroy', $this->event))->assertForbidden();
        $this->assertModelExists($this->event);

        // Die Seite bietet nur an, was auch erlaubt ist.
        $this->get(route('assets.show', $this->asset))->assertOk()
            ->assertSee(route('support-events.store', $this->asset))
            ->assertDontSee(__('support.delete_confirm'));
    }

    public function test_tenant_admins_and_admins_can_delete(): void
    {
        foreach ([$this->tenantAdminFor($this->tenant), $this->admin()] as $user) {
            $event = SupportEvent::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenant->id, 'asset_id' => $this->asset->id,
            ] + $this->formData());

            $this->actingAs($user)->delete(route('support-events.destroy', $event))->assertRedirect();
            $this->assertModelMissing($event);
        }
    }

    public function test_foreign_tenants_are_rejected(): void
    {
        $other = Tenant::factory()->create();

        foreach ([$this->tenantAdminFor($other), $this->customerFor($other, ...array_keys(User::PERMISSIONS))] as $user) {
            $this->actingAs($user);

            $this->post(route('support-events.store', $this->asset), $this->formData())->assertNotFound();
            $this->put(route('support-events.update', $this->event), $this->formData())->assertNotFound();
            $this->delete(route('support-events.destroy', $this->event))->assertNotFound();
        }

        $this->assertDatabaseCount('support_events', 1);
        $this->assertSame('Alt', $this->event->fresh()->title);
    }
}
