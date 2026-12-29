<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Regeln, die sich am Quelltext prüfen lassen und sonst erst im Betrieb auffallen. */
class SourceRulesTest extends TestCase
{
    /** @return list<string> Fundstellen „Datei:Zeile" */
    private function findings(string $pattern, array $dirs, string $extension): array
    {
        $found = [];
        foreach (File::allFiles(array_map(base_path(...), $dirs)) as $file) {
            if (! str_ends_with($file->getFilename(), $extension)) {
                continue;
            }
            foreach (file($file->getPathname()) as $i => $line) {
                if (preg_match($pattern, $line)) {
                    $found[] = $file->getFilename().':'.($i + 1);
                }
            }
        }

        return $found;
    }

    public function test_values_are_never_inserted_as_html_by_scripts(): void
    {
        // Erlaubt ist nur ein festes Gerüst: innerHTML gefolgt von Literalen ohne Variable.
        $pattern = '/(innerHTML\s*=(?!=).*\+\s*[A-Za-z(]|outerHTML\s*=|insertAdjacentHTML|document\.write)/';

        $this->assertSame([], $this->findings($pattern, ['public/js'], '.js'));
        $this->assertSame([], $this->findings($pattern, ['app', 'resources/views'], '.blade.php'));
    }

    public function test_views_contain_no_inline_handlers(): void
    {
        // Die CSP würde sie blockieren – sie blieben wirkungslos, ohne dass es auffällt.
        $this->assertSame([], $this->findings('/<[a-z][^>]*\son[a-z]+\s*=\s*["\']/i', ['app', 'resources/views'], '.blade.php'));
    }

    public function test_php_files_have_no_syntax_errors(): void
    {
        // Laravel übergeht defekte Artisan-Befehle beim Suchen ohne Meldung.
        foreach (File::allFiles(array_map(base_path(...), ['app', 'config', 'database', 'lang', 'routes'])) as $file) {
            if ($file->getExtension() === 'php' && ! str_ends_with($file->getFilename(), '.blade.php')) {
                try {
                    token_get_all($file->getContents(), TOKEN_PARSE);
                } catch (\ParseError $e) {
                    $this->fail($file->getRelativePathname().': '.$e->getMessage());
                }
            }
        }

        $this->addToAssertionCount(1);
    }

    public function test_actions_are_pinned_to_commits(): void
    {
        foreach (File::glob(base_path('.github/workflows/*.yml')) as $workflow) {
            preg_match_all('/uses: (.+)/', File::get($workflow), $uses);
            $this->assertNotEmpty($uses[1]);

            foreach ($uses[1] as $action) {
                $this->assertMatchesRegularExpression('/^[\w.\/-]+@[0-9a-f]{40} # v?\d+(\.\d+)*$/', $action);
            }
        }
    }

    public function test_env_is_read_only_in_config(): void
    {
        // Mit gespeichertem Config-Cache liefert env() sonst null.
        $this->assertSame([], $this->findings('/(?<![\w>:$.])env\(["\']/', ['app', 'bootstrap', 'database', 'resources', 'routes'], '.php'));
    }

    public function test_texts_do_not_start_with_a_symbol(): void
    {
        // Schaltflächen tragen Wörter, siehe interface.md. Der Text dient oft auch als Seitentitel.
        $this->assertSame([], $this->findings('/=> [\'"][+＋×»›→]/u', ['lang'], '.php'));
    }

    public function test_german_and_english_have_the_same_texts(): void
    {
        foreach (File::files(lang_path('de')) as $file) {
            $english = lang_path('en/'.$file->getFilename());

            // Für diese beiden bringt Laravel die englischen Texte mit.
            if (in_array($file->getFilename(), ['auth.php', 'validation.php'], true)) {
                continue;
            }

            $this->assertEqualsCanonicalizing(
                array_keys(Arr::dot(require $file->getPathname())),
                array_keys(Arr::dot(require $english)),
                $file->getFilename()
            );
        }
    }

    public function test_readme_shows_the_preview(): void
    {
        $this->assertStringContainsString('](.github/preview.webp)', file_get_contents(base_path('README.md')));
        $this->assertSame('image/webp', getimagesize(base_path('.github/preview.webp'))['mime']);
    }
}
