<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use App\Models\VirtualAsset;
use App\Models\WarrantyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Garantieende aus Kaufdatum und Garantieform, dazu die beiden nächtlichen Befehle. */
class WarrantyTest extends TestCase
{
    use RefreshDatabase;

    private function assetWith(int $months, string $purchased): Asset
    {
        $tenant = Tenant::factory()->create();
        $type = WarrantyType::create(['name' => 'Garantie', 'validity_months' => $months, 'tenant_id' => $tenant->id]);

        return Asset::factory()->create([
            'tenant_id' => $tenant->id, 'warranty_type_id' => $type->id, 'purchase_date' => $purchased,
        ]);
    }

    public function test_end_is_the_last_day_of_a_shorter_month(): void
    {
        $this->assertSame('2026-06-15', $this->assetWith(24, '2024-06-15')->warranty_until->toDateString());
        $this->assertSame('2025-02-28', $this->assetWith(6, '2024-08-31')->warranty_until->toDateString());
    }

    public function test_changing_the_warranty_type_updates_its_devices(): void
    {
        $asset = $this->assetWith(12, '2025-01-10');

        WarrantyType::withoutGlobalScopes()->sole()->update(['validity_months' => 36]);

        $this->assertSame('2028-01-10', $asset->fresh()->warranty_until->toDateString());
    }

    public function test_refresh_command_corrects_stored_values(): void
    {
        $asset = $this->assetWith(6, '2024-08-31');
        DB::table('assets')->update(['warranty_until' => '2025-03-03']);

        $this->artisan('assets:refresh-warranty-until')->assertSuccessful();

        $this->assertSame('2025-02-28', $asset->fresh()->warranty_until->toDateString());
    }

    public function test_expire_command_changes_only_what_has_expired(): void
    {
        $tenant = Tenant::factory()->create();
        foreach (['alt' => 'active', 'ausgemustert' => 'retired', 'neu' => 'active'] as $name => $status) {
            VirtualAsset::create(['tenant_id' => $tenant->id, 'type' => 'software', 'name' => $name, 'status' => $status]);
        }
        // Am Modell vorbei, wie nach bloßem Zeitablauf.
        DB::table('virtual_assets')->update(['expires_on' => now()->subDay()->toDateString()]);
        DB::table('virtual_assets')->where('name', 'neu')->update(['expires_on' => now()->addMonth()->toDateString()]);

        $this->artisan('virtual-assets:expire')->assertSuccessful();

        $this->assertEquals(
            ['alt' => 'expired', 'ausgemustert' => 'retired', 'neu' => 'active'],
            DB::table('virtual_assets')->pluck('status', 'name')->all()
        );
    }

    public function test_support_overview_shows_only_own_devices(): void
    {
        $own = $this->assetWith(12, now()->subYear()->toDateString());
        $foreign = $this->assetWith(12, now()->subYear()->toDateString());

        $this->get(route('support.index'))->assertRedirect(route('login'));

        $user = $this->customerFor(Tenant::findOrFail($own->tenant_id));
        foreach (['all', 'expired'] as $filter) {
            $this->actingAs($user)->get(route('support.index', ['filter' => $filter]))->assertOk()
                ->assertSee($own->asset_tag)->assertDontSee($foreign->asset_tag);
        }
    }
}
