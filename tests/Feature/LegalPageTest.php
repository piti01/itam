<?php

namespace Tests\Feature;

use App\Models\LegalPage;
use App\Models\Tenant;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegalPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'de');
    }

    private function page(): LegalPage
    {
        return LegalPage::firstOrCreate(['slug' => 'impressum', 'locale' => 'de'], ['title' => 'Impressum', 'content' => '']);
    }

    public function test_pages_are_public_but_only_admins_edit_them(): void
    {
        $page = $this->page();
        $tenant = Tenant::factory()->create();
        $data = ['title' => 'Übernommen', 'content' => ''];

        $this->get(route('legal.show', 'impressum'))->assertOk()->assertSee($page->title);
        $this->get('/rechtliches/unbekannt')->assertNotFound();

        $this->put(route('legal.update', $page), $data)->assertRedirect(route('login'));

        foreach ([$this->customerFor($tenant), $this->tenantAdminFor($tenant)] as $user) {
            $this->actingAs($user);
            $this->get(route('legal.index'))->assertForbidden();
            $this->get(route('legal.edit', $page))->assertForbidden();
            $this->put(route('legal.update', $page), $data)->assertForbidden();
        }

        $this->assertDatabaseMissing('legal_pages', ['title' => 'Übernommen']);
    }

    public function test_scripts_are_removed_when_saving(): void
    {
        $page = $this->page();

        $this->actingAs($this->admin())->get(route('legal.edit', $page))->assertOk();
        $this->put(route('legal.update', $page), [
            'title' => 'Impressum', 'content' => '<p>Anschrift</p><script>boese()</script>',
        ])->assertSessionHasNoErrors();

        $this->get(route('legal.show', 'impressum'))->assertSee('<p>Anschrift</p>', false)->assertDontSee('boese()', false);
    }

    /** @return array<string, array{string, string}> Eingabe, verbotener Rest */
    public static function dangerousHtml(): array
    {
        return [
            'Skript' => ['<script>x()</script>', 'x()'],
            'Ereignis-Attribut' => ['<p onclick="x()">a</p>', 'onclick'],
            'Attribut in Großschreibung' => ['<P ONMOUSEOVER=x()>a</P>', 'mouseover'],
            'Bild mit onerror' => ['<img src=x onerror=x()>', 'onerror'],
            'SVG' => ['<svg><a xlink:href="javascript:x()">a</a></svg>', 'svg'],
            'javascript-Verweis' => ['<a href="javascript:x()">a</a>', 'javascript'],
            'verschleierter Verweis' => ["<a href=\" java\tscript:x()\">a</a>", 'script'],
            'kodierter Verweis' => ['<a href="&#106;avascript:x()">a</a>', 'javascript'],
            'data-Verweis' => ['<a href="data:text/html,x">a</a>', 'data:'],
            'Rahmen' => ['<iframe src="https://example.test"></iframe>', 'iframe'],
            'Stil' => ['<p style="position:fixed">a</p>', 'style'],
            'PHP' => ['<?php x(); ?>', 'x()'],
            'kaputte Verschachtelung' => ['<scr<script>ipt>x()</script>', '<script'],
        ];
    }

    #[DataProvider('dangerousHtml')]
    public function test_dangerous_html_is_filtered(string $html, string $forbidden): void
    {
        $this->assertStringNotContainsStringIgnoringCase($forbidden, HtmlSanitizer::clean($html));
    }

    public function test_harmless_markup_survives(): void
    {
        $html = '<h2>Größe</h2><p>Text mit <strong>Betonung</strong> und <a href="https://example.test">Verweis</a></p>';

        $clean = HtmlSanitizer::clean($html);

        $this->assertStringContainsString('<strong>Betonung</strong>', $clean);
        $this->assertStringContainsString('href="https://example.test"', $clean);
        $this->assertStringContainsString('Größe', html_entity_decode($clean));
    }
}
