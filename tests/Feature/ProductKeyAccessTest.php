<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\UserCryptoKey;
use App\Models\VirtualAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Der Server verwahrt nur Chiffrate. Geprüft wird, wer sie bekommt und wer sie ersetzen darf. */
class ProductKeyAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sicher-Genug-2026!';

    private function wrapped(string $key): array
    {
        return [
            'wrapped_master_key' => $key, 'kdf_salt' => 'c2FsdA==', 'kdf_iterations' => 600000,
            'kdf_algo' => 'PBKDF2-SHA256', 'scheme_version' => 1,
        ];
    }

    private function storeKeyFor(User $user, string $key): void
    {
        UserCryptoKey::create(['user_id' => $user->id] + $this->wrapped($key));
    }

    public function test_guest_gets_no_key(): void
    {
        $this->getJson(route('crypto.key.show'))->assertUnauthorized();
        $this->postJson(route('crypto.key.store'), $this->wrapped('gast'))->assertUnauthorized();

        $this->assertDatabaseCount('user_crypto_keys', 0);
    }

    public function test_user_gets_only_the_own_key(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = $this->customerFor($tenant);
        $this->storeKeyFor($owner, 'schluessel-des-besitzers');

        $this->actingAs($owner)->getJson(route('crypto.key.show'))
            ->assertOk()->assertExactJson($this->wrapped('schluessel-des-besitzers'));

        foreach ([$this->customerFor($tenant), $this->tenantAdminFor($tenant), $this->admin()] as $other) {
            $this->actingAs($other)->getJson(route('crypto.key.show', ['user_id' => $owner->id]))->assertNoContent();
        }
    }

    public function test_key_is_stored_for_the_current_user_only(): void
    {
        $tenant = Tenant::factory()->create();
        $victim = $this->customerFor($tenant);
        $user = $this->customerFor($tenant);

        $this->actingAs($user)
            ->postJson(route('crypto.key.store'), $this->wrapped('eigener') + ['user_id' => $victim->id])
            ->assertCreated();

        $this->assertDatabaseHas('user_crypto_keys', ['user_id' => $user->id, 'wrapped_master_key' => 'eigener']);
        $this->assertDatabaseMissing('user_crypto_keys', ['user_id' => $victim->id]);
    }

    public function test_existing_key_is_not_overwritten(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());
        $this->storeKeyFor($user, 'alt');

        $this->actingAs($user)->postJson(route('crypto.key.store'), $this->wrapped('neu'))->assertConflict();

        $this->assertDatabaseHas('user_crypto_keys', ['user_id' => $user->id, 'wrapped_master_key' => 'alt']);
    }

    public function test_product_key_is_delivered_only_to_its_owner(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = $this->admin();

        $this->actingAs($owner)->post(route('virtual-assets.store'), [
            'tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'Office', 'status' => 'active',
            'product_key_cipher' => 'GEHEIMES-CHIFFRAT', 'product_key_owner_id' => $this->admin()->id,
        ])->assertSessionHasNoErrors();

        // Besitzer ist, wer den Schlüssel erfasst hat – nicht, wer im Formular steht.
        $license = VirtualAsset::withoutTenantScope()->sole();
        $this->assertSame($owner->id, $license->product_key_owner_id);

        $this->get(route('virtual-assets.show', $license))->assertOk()->assertSee('GEHEIMES-CHIFFRAT');
        $this->assertArrayNotHasKey('product_key_cipher', $license->toArray());

        foreach ([$this->customerFor($tenant), $this->tenantAdminFor($tenant), $this->admin()] as $other) {
            $this->actingAs($other)->get(route('virtual-assets.show', $license))
                ->assertOk()->assertDontSee('GEHEIMES-CHIFFRAT');
        }

        // Auch das Bearbeiten-Formular verrät es keinem anderen Administrator.
        $this->get(route('virtual-assets.edit', $license))->assertOk()->assertDontSee('GEHEIMES-CHIFFRAT');
    }

    public function test_password_change_replaces_password_and_key_together(): void
    {
        $user = $this->customerFor(Tenant::factory()->create());
        $other = $this->customerFor(Tenant::factory()->create());
        $this->storeKeyFor($user, 'alt');
        $this->storeKeyFor($other, 'fremd');
        $data = [
            'current_password' => 'password',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ];
        $this->actingAs($user);

        // Ohne neu verpackten Schlüssel wären alle Produkt-Keys verloren.
        $this->put(route('settings.password'), $data)->assertSessionHasErrors('wrapped_master_key');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put(route('settings.password'), $data + $this->wrapped('neu'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
        $this->assertDatabaseHas('user_crypto_keys', ['user_id' => $user->id, 'wrapped_master_key' => 'neu']);
        $this->assertDatabaseHas('user_crypto_keys', ['user_id' => $other->id, 'wrapped_master_key' => 'fremd']);
    }
}
