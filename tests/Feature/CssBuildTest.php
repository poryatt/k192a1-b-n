<?php

namespace Tests\Feature;

use Tests\TestCase;

class CssBuildTest extends TestCase
{
    public function test_built_css_matches_source_files(): void
    {
        $this->artisan('assets:css', ['--check' => true])->assertSuccessful();
    }
}
