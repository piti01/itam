<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DependencyScriptTest extends TestCase
{
    public function test_list_also_shows_versions_that_need_a_newer_php(): void
    {
        // Attrappen statt composer und gh: Der Test braucht kein Netz.
        $bin = sys_get_temp_dir().'/itam-'.bin2hex(random_bytes(8));
        File::makeDirectory($bin);

        try {
            File::put("$bin/composer", "#!/bin/sh\necho \"composer \$*\"\n");
            File::put("$bin/gh", "#!/bin/sh\necho v1.0.0\n");
            chmod("$bin/composer", 0755);
            chmod("$bin/gh", 0755);

            $result = Process::env(['PATH' => $bin.':'.getenv('PATH')])
                ->run([base_path('.github/dependencies.sh'), 'list']);
        } finally {
            File::deleteDirectory($bin);
        }

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertStringContainsString('composer outdated --direct --ignore-platform-reqs', $result->output());
    }
}
