<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class MotionShellTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const NOTICE_TEXT = 'کاهش حرکت در سیستم‌عامل شما فعال است؛ بنابراین انیمیشن‌های برنامه غیرفعال شده‌اند.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_ambient_glow_component_renders_decorative_field_with_three_blobs(): void
    {
        $html = Blade::render('<x-ambient-glow />');

        $this->assertStringContainsString('<div class="glow-field" aria-hidden="true">', $html);
        $this->assertStringContainsString('glow-field__blob glow-field__blob--a', $html);
        $this->assertStringContainsString('glow-field__blob glow-field__blob--b', $html);
        $this->assertStringContainsString('glow-field__blob glow-field__blob--c', $html);
        $this->assertSame(3, substr_count($html, 'class="glow-field__blob '));
    }

    public function test_dashboard_and_progress_heroes_opt_into_the_glow_field(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        foreach ([route('dashboard'), route('dashboard.progress')] as $url) {
            $response = $this->actingAs($owner)->get($url);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertStringContainsString('<div class="page-header page-header--glow">', $html);
            $this->assertMatchesRegularExpression(
                '/<div class="page-header page-header--glow">\s*<div class="glow-field" aria-hidden="true">/',
                $html
            );
        }
    }

    public function test_layout_wires_the_pagereveal_gate_and_reduced_motion_notice(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->get(route('dashboard'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('window.addEventListener("pagereveal"', $html);
        $this->assertStringContainsString('if (e.viewTransition)', $html);
        $this->assertStringContainsString('document.documentElement.classList.add("vt-active")', $html);

        $this->assertStringContainsString('data-motion-notice', $html);
        $this->assertStringContainsString('x-cloak', $html);
        $this->assertStringContainsString('motion-pop-enter', $html);
        $this->assertStringContainsString('motion-pop-leave', $html);
        $this->assertStringContainsString("sessionStorage.getItem('kabin-motion-notice-dismissed')", $html);
        $this->assertStringContainsString("sessionStorage.setItem('kabin-motion-notice-dismissed', '1')", $html);
        $this->assertStringContainsString(self::NOTICE_TEXT, $html);
        $this->assertStringContainsString('>متوجه شدم</button>', $html);
    }
}
