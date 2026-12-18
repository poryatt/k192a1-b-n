<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class MotionTestPageTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_motion_test_page_is_auth_only_and_scoped_to_its_own_route(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->get(route('motion-test'))->assertRedirect(route('login'));

        $this->actingAs($owner)
            ->get(route('motion-test'))
            ->assertOk()
            ->assertSee('href="'.route('motion-test').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('motion-demo__circle', false)
            ->assertSee('data-motion-demo', false)
            ->assertSee('data-motion-live', false)
            ->assertSee('data-motion-proof', false)
            ->assertSee('images/motion-test/frame-1.png', false)
            ->assertSee('images/motion-test/frame-4.png', false)
            ->assertSee('var durationMs = 3600;', false)
            ->assertSee('کاهش حرکت در مرورگر فعال است.');

        foreach (range(1, 4) as $frame) {
            $this->assertFileExists(public_path("images/motion-test/frame-{$frame}.png"));
        }

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('motion-test').'"', false)
            ->assertDontSee('motion-demo__circle', false)
            ->assertDontSee('data-motion-demo', false)
            ->assertDontSee('data-motion-proof', false)
            ->assertDontSee('var durationMs = 3600;', false);
    }
}
