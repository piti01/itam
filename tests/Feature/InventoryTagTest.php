<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use App\Models\VirtualAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_uses_the_prefix_of_the_tenant(): void
    {
        $asset = Asset::factory()->create(['tenant_id' => Tenant::factory()->create(['asset_tag_prefix' => 'ABC'])->id]);

        $this->assertMatchesRegularExpression('/^ABC-0*'.$asset->id.'$/', $asset->asset_tag);
    }

    public function test_a_tag_already_taken_by_hand_is_avoided(): void
    {
        $tenant = Tenant::factory()->create(['asset_tag_prefix' => 'ABC']);
        $data = ['tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'x', 'status' => 'active'];

        foreach ([fn (array $d = []) => Asset::factory()->create(['tenant_id' => $tenant->id] + $d),
            fn (array $d = []) => VirtualAsset::create($data + $d)] as $create) {
            $first = $create();
            $next = preg_replace_callback('/\d+$/', fn ($m) => str_pad((string) ($first->id + 2), strlen($m[0]), '0', STR_PAD_LEFT), $first->asset_tag);
            $create(['asset_tag' => $next]);

            $this->assertSame($next.'-2', $create()->fresh()->asset_tag);
        }
    }

    public function test_search_treats_wildcards_literally(): void
    {
        // SQLite kennt ohne ESCAPE kein Escape-Zeichen; produktiv läuft MariaDB.
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('Nur mit MariaDB aussagekräftig.');
        }

        $tenant = Tenant::factory()->create();
        foreach (['Rabatt 100%', 'Rabatt 100 Euro', 'Pfad C:\\Temp'] as $name) {
            Asset::factory()->create(['tenant_id' => $tenant->id, 'name' => $name]);
        }

        $this->assertSame(['Rabatt 100%'], Asset::withoutGlobalScopes()->search('100%')->pluck('name')->all());
        $this->assertSame(['Pfad C:\\Temp'], Asset::withoutGlobalScopes()->search('C:\\Temp')->pluck('name')->all());
    }
}
