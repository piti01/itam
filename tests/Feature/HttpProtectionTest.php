<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Sicherheits-Header, Mengenbegrenzung und was ohne Anmeldung erreichbar ist. */
class HttpProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_response_carries_the_security_headers(): void
    {
        foreach ([route('login') => 200, '/gibt-es-nicht' => 404, route('assets.index') => 302] as $url => $status) {
            $response = $this->get($url)->assertStatus($status)
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        }
    }

    public function test_the_nonce_matches_the_page_and_changes_per_request(): void
    {
        $this->actingAs($this->admin());
        $nonces = [];

        for ($i = 0; $i < 2; $i++) {
            $this->refreshApplicationNonce();
            $response = $this->get(route('assets.create'))->assertOk();
            preg_match("/script-src[^;]*'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $match);
            $response->assertSee('nonce="'.$match[1].'"', false);
            $nonces[] = $match[1];
        }

        $this->assertNotSame($nonces[0], $nonces[1]);
        $this->assertStringNotContainsString("'unsafe-inline'", strstr($response->headers->get('Content-Security-Policy'), 'style-src', true));
    }

    /** Im Test lebt der Container über mehrere Anfragen, im Betrieb nur für eine. */
    private function refreshApplicationNonce(): void
    {
        $this->app->forgetInstance(\App\Support\Csp::class);
    }

    public function test_only_these_routes_work_without_signing_in(): void
    {
        $public = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route) => in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->uri())->unique()->sort()->values()->all();

        $this->assertSame(['a/{publicId}', 'login', 'login/{tenant}', 'rechtliches/{slug}'], $public);
    }

    public function test_login_is_limited_independently_of_scans(): void
    {
        $asset = Asset::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        for ($i = 0; $i < 15; $i++) {
            $this->get(route('assets.scan', $asset->public_id))->assertRedirect();
        }

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => "a$i@example.test", 'password' => 'falsch'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'b@example.test', 'password' => 'falsch'])->assertTooManyRequests();
    }

    public function test_guessing_the_current_password_is_limited(): void
    {
        $this->actingAs($this->admin());

        for ($i = 0; $i < 10; $i++) {
            $this->put(route('settings.password'), ['current_password' => 'falsch'])->assertRedirect();
        }
        $this->put(route('settings.password'), ['current_password' => 'falsch'])->assertTooManyRequests();
    }

    public function test_scan_reveals_nothing_and_leads_to_the_device_after_login(): void
    {
        $tenant = Tenant::factory()->create();
        $asset = Asset::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Geheimes Notebook']);
        $user = $this->customerFor($tenant);

        $this->get(route('assets.scan', 'unbekannt'))->assertNotFound();
        $this->get(route('assets.scan', $asset->public_id))
            ->assertRedirect(route('login.tenant', $tenant->slug))
            ->assertDontSee('Geheimes Notebook');

        $this->post(route('login.tenant.store', $tenant->slug), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('assets.show', $asset));

        // Wer angemeldet ist, aber zu einem anderen Mandanten gehört, sieht nichts.
        $this->actingAs($this->customerFor(Tenant::factory()->create()))
            ->followingRedirects()->get(route('assets.scan', $asset->public_id))->assertNotFound();
    }
}
