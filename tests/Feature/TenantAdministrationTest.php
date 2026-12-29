<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\VirtualAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private function formData(Tenant $tenant, array $data = []): array
    {
        return $data + ['name' => $tenant->name, 'owner_type' => 'company', 'is_active' => 1];
    }

    public function test_empty_slug_keeps_the_login_address(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Musterstadt']);
        $slug = $tenant->slug;

        $this->actingAs($this->admin())
            ->put(route('tenants.update', $tenant), $this->formData($tenant, ['name' => 'Umbenannt', 'slug' => '']))
            ->assertRedirect(route('tenants.show', $tenant));

        $tenant->refresh();
        $this->assertSame(['Umbenannt', $slug], [$tenant->name, $tenant->slug]);
    }

    public function test_tenant_with_virtual_assets_cannot_be_deleted(): void
    {
        $tenant = Tenant::factory()->create();
        $license = VirtualAsset::create([
            'tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'Office', 'status' => 'active',
        ]);

        $this->actingAs($this->admin())->delete(route('tenants.destroy', $tenant))->assertSessionHas('error');
        $this->assertModelExists($tenant);

        $license->delete();
        $this->delete(route('tenants.destroy', $tenant))->assertRedirect(route('tenants.index'));
        $this->assertModelMissing($tenant);
    }

    public function test_logo_is_reencoded_replaced_and_removed_with_the_tenant(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create();
        $this->actingAs($this->admin());

        // Hinter dem Bild angehängter Code darf die Neuerzeugung nicht überstehen.
        $image = UploadedFile::fake()->image('logo.jpg', 1600, 400);
        file_put_contents($image->getRealPath(), '<?php system("id"); ?>', FILE_APPEND);
        $this->put(route('tenants.update', $tenant), $this->formData($tenant, ['logo' => $image]))->assertSessionHasNoErrors();

        $first = $tenant->fresh()->logo_path;
        $png = Storage::disk('public')->get($first);
        $this->assertStringEndsWith('.png', $first);
        $this->assertStringNotContainsString('<?php', $png);
        $this->assertSame([800, 200], array_slice(getimagesizefromstring($png), 0, 2));

        $this->put(route('tenants.update', $tenant), $this->formData($tenant, ['logo' => UploadedFile::fake()->image('neu.png')]));
        Storage::disk('public')->assertMissing($first);

        $this->delete(route('tenants.destroy', $tenant));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_only_images_are_accepted_as_logo(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create();
        $this->actingAs($this->admin());

        foreach ([
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
            UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
        ] as $file) {
            $this->put(route('tenants.update', $tenant), $this->formData($tenant, ['logo' => $file]))
                ->assertSessionHasErrors('logo');
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
