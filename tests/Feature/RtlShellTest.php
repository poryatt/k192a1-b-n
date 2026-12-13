<?php

namespace Tests\Feature;

use Tests\TestCase;

class RtlShellTest extends TestCase
{
    public function test_home_page_renders_the_persian_rtl_prototype_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('lang="fa"', false);
        $response->assertSee('کابین حقوق و بیمه ۱۴۰۵');
        $response->assertSee('این نسخه غیرتولیدی است');
        $response->assertSee('ورود به کابین');
    }

    public function test_shell_loads_local_assets_without_a_cdn(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('cdn.jsdelivr.net');
        $response->assertSee('vendor/bootstrap/bootstrap.rtl.min.css', false);
        $response->assertSee('vendor/vazirmatn/Vazirmatn-variable.woff2', false);
        $response->assertSee('vendor/alpinejs/alpine.min.js', false);
    }

    public function test_missing_page_uses_the_persian_error_shell(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('این صفحه پیدا نشد');
    }

    public function test_application_defaults_to_persian_and_utc(): void
    {
        $this->assertSame('fa', config('app.locale'));
        $this->assertSame('fa', config('app.fallback_locale'));
        $this->assertSame('UTC', config('app.timezone'));
    }
}
