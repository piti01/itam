<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserCryptoKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedWith(?string $password): User
    {
        config(['assetmanagement.admin.email' => 'chef@example.test', 'assetmanagement.admin.password' => $password]);
        Artisan::call('db:seed', ['--force' => true]);

        return User::where('email', 'chef@example.test')->sole();
    }

    public function test_without_a_password_a_random_one_is_shown_once(): void
    {
        $user = $this->seedWith(null);

        $this->assertTrue($user->isAdmin());
        $this->assertFalse(Hash::check('admin12345', $user->password));
        $this->assertSame(1, preg_match('/angezeigt\): (\S{20})/u', Artisan::output(), $match));
        $this->assertTrue(Hash::check($match[1], $user->password));

        // Ein zweiter Lauf lässt das Passwort in Ruhe.
        $this->assertSame($user->password, $this->seedWith(null)->password);
    }

    public function test_configured_password_is_set_and_keeps_product_keys_if_unchanged(): void
    {
        $user = $this->seedWith('Erstes-Passwort-2026!');
        UserCryptoKey::create([
            'user_id' => $user->id, 'wrapped_master_key' => 'x', 'kdf_salt' => 'x',
            'kdf_iterations' => 600000, 'kdf_algo' => 'PBKDF2-SHA256', 'scheme_version' => 1,
        ]);

        $this->assertTrue(Hash::check('Erstes-Passwort-2026!', $this->seedWith('Erstes-Passwort-2026!')->password));
        $this->assertDatabaseCount('user_crypto_keys', 1);

        $this->assertTrue(Hash::check('Zweites-Passwort-2026!', $this->seedWith('Zweites-Passwort-2026!')->password));
        $this->assertDatabaseCount('user_crypto_keys', 0);
    }
}
