<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetTemplate;
use App\Models\Category;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WarrantyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Kategorien, Standorte, Vorlagen und Garantieformen – mandanteneigen oder global (tenant_id NULL). */
class MasterDataAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, class-string, array<string, mixed>}> */
    public static function resources(): array
    {
        return [
            'Kategorien' => ['categories', Category::class, ['type' => 'hardware']],
            'Standorte' => ['locations', Location::class, []],
            'Vorlagen' => ['templates', AssetTemplate::class, ['type' => 'hardware']],
            'Garantieformen' => ['warranty-types', WarrantyType::class, ['validity_months' => 24]],
        ];
    }

    #[DataProvider('resources')]
    public function test_guests_and_customers_are_rejected(string $route, string $model, array $data): void
    {
        $tenant = Tenant::factory()->create();
        $record = $model::create(['name' => 'Alt', 'tenant_id' => $tenant->id] + $data);

        $this->get(route("$route.index"))->assertRedirect(route('login'));
        $this->post(route("$route.store"), ['name' => 'Neu'] + $data)->assertRedirect(route('login'));

        $this->actingAs($this->customerFor($tenant, ...array_keys(User::PERMISSIONS)));
        $this->get(route("$route.index"))->assertForbidden();
        $this->post(route("$route.store"), ['name' => 'Neu'] + $data)->assertForbidden();
        $this->put(route("$route.update", $record), ['name' => 'Neu'] + $data)->assertForbidden();
        $this->delete(route("$route.destroy", $record))->assertForbidden();

        $this->assertDatabaseCount($record->getTable(), 1);
        $this->assertDatabaseHas($record->getTable(), ['name' => 'Alt']);
    }

    #[DataProvider('resources')]
    public function test_tenant_admin_maintains_only_own_records(string $route, string $model, array $data): void
    {
        [$tenant, $other] = Tenant::factory()->count(2)->create();
        $foreign = $model::create(['name' => 'Fremd', 'tenant_id' => $other->id] + $data);
        $global = $model::create(['name' => 'Global', 'tenant_id' => null] + $data);
        $table = $global->getTable();

        $this->actingAs($this->tenantAdminFor($tenant));

        // Ein fremder Mandant im Formular ändert nichts daran, wem der Eintrag gehört.
        $this->post(route("$route.store"), ['name' => 'Eigen', 'tenant_id' => $other->id] + $data)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['name' => 'Eigen', 'tenant_id' => $tenant->id]);

        $this->get(route("$route.index"))->assertOk()->assertSee('Eigen')->assertSee('Global')->assertDontSee('Fremd');

        $own = $model::withoutGlobalScopes()->where('name', 'Eigen')->sole();
        $this->put(route("$route.update", $own), ['name' => 'Umbenannt', 'tenant_id' => $other->id] + $data)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['id' => $own->id, 'name' => 'Umbenannt', 'tenant_id' => $tenant->id]);

        foreach ([[$foreign, 404], [$global, 403]] as [$record, $status]) {
            $this->get(route("$route.edit", $record))->assertStatus($status);
            $this->put(route("$route.update", $record), ['name' => 'Gekapert'] + $data)->assertStatus($status);
            $this->delete(route("$route.destroy", $record))->assertStatus($status);
        }
        $this->assertDatabaseMissing($table, ['name' => 'Gekapert']);

        $this->delete(route("$route.destroy", $own))->assertRedirect();
        $this->assertDatabaseCount($table, 2);
    }

    #[DataProvider('resources')]
    public function test_global_records_stay_global_when_edited(string $route, string $model, array $data): void
    {
        $tenant = Tenant::factory()->create();
        $global = $model::create(['name' => 'Global', 'tenant_id' => null] + $data);

        $this->actingAs($this->admin())
            ->put(route("$route.update", $global), ['name' => 'Weiter global', 'tenant_id' => $tenant->id] + $data)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas($global->getTable(), ['name' => 'Weiter global', 'tenant_id' => null]);
    }

    public function test_global_template_cannot_reference_a_tenants_category(): void
    {
        $tenant = Tenant::factory()->create();
        $category = Category::create(['name' => 'Intern', 'type' => 'hardware', 'tenant_id' => $tenant->id]);
        $template = AssetTemplate::create(['name' => 'Global', 'type' => 'hardware', 'tenant_id' => null]);

        $this->actingAs($this->admin())->put(route('templates.update', $template), [
            'name' => 'Global', 'type' => 'hardware', 'category_id' => $category->id, 'tenant_id' => $tenant->id,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_devices_accept_only_own_or_global_master_data(): void
    {
        [$tenant, $other] = Tenant::factory()->count(2)->create();
        $foreign = Category::create(['name' => 'Fremd', 'type' => 'hardware', 'tenant_id' => $other->id]);
        $global = Category::create(['name' => 'Global', 'type' => 'hardware', 'tenant_id' => null]);
        $data = ['name' => 'Notebook', 'status' => 'in_use', 'tenant_id' => $tenant->id];

        $this->actingAs($this->customerFor($tenant, 'may_manage_assets'));

        $this->post(route('assets.store'), $data + ['category_id' => $foreign->id])->assertSessionHasErrors('category_id');
        $this->post(route('assets.store'), $data + ['category_id' => $global->id])->assertSessionHasNoErrors();
        $this->assertSame($tenant->id, Asset::withoutGlobalScopes()->sole()->tenant_id);
    }

    public function test_suggestions_are_available_to_everyone_who_creates_devices(): void
    {
        [$tenant, $other] = Tenant::factory()->count(2)->create();
        foreach (['ThinkPad eigen' => $tenant->id, 'ThinkPad global' => null, 'ThinkPad fremd' => $other->id] as $name => $id) {
            AssetTemplate::create(['name' => $name, 'type' => 'hardware', 'tenant_id' => $id]);
        }
        $url = route('templates.suggest', ['tenant' => $tenant->id, 'kind' => 'hardware', 'q' => 'think']);

        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($this->customerFor($tenant))->getJson($url)->assertForbidden();
        $this->actingAs($this->customerFor($other, 'may_manage_assets'))->getJson($url)->assertForbidden();

        foreach ([$this->customerFor($tenant, 'may_manage_assets'), $this->tenantAdminFor($tenant), $this->admin()] as $user) {
            $names = $this->actingAs($user)->getJson($url)->assertOk()->json('*.name');
            $this->assertSame(['ThinkPad eigen', 'ThinkPad global'], $names);
        }
    }
}
