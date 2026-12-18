<?php

namespace Tests\Feature;

use App\Support\PrototypeProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class DashboardProgressTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_progress_page_separates_done_in_progress_and_not_done(): void
    {
        $company = $this->makeCompany(['name' => 'شرکت پیشرفت']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get(route('dashboard.progress'))
            ->assertOk()
            ->assertSee('شرکت پیشرفت')
            ->assertSee('انجام‌شده')
            ->assertSee('در حال انجام')
            ->assertSee('انجام‌نشده')
            ->assertSee('نمونهٔ غیرتولیدی')
            ->assertSee('W1-PEOPLE-01')
            ->assertSee('W1-CONTRACTS-02')
            ->assertSee('W1-IMPORT-03')
            ->assertSee('W2-PAY-01')
            ->assertSee('E23')
            ->assertSee('G1–G6')
            ->assertSee('href="'.route('dashboard').'"', false);
    }

    public function test_progress_page_explains_phases_tasks_features_and_subitems(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->get(route('dashboard.progress'));

        $response->assertOk()
            ->assertSee('راهنمای فازها و وضعیت‌ها')
            ->assertSee('فاز ۰ — رفع انسداد و شواهد')
            ->assertSee('فاز ۵')
            ->assertSee('W0-L0-01')
            ->assertSee('این کار چیست؟')
            ->assertSee('چرا مهم است؟')
            ->assertSeeInOrder(['این کار چیست؟', 'زیرموارد این کار'])
            ->assertSee('زیرموارد قابلیت')
            ->assertSeeInOrder(['F03', 'قرارداد، مزایا و تغییر حقوق', 'انجام‌شده'])
            ->assertSeeInOrder(['F11', 'محاسبهٔ حقوق', 'در بازبینی'])
            ->assertSeeInOrder(['F17', 'پشتیبان‌گیری و بازیابی', 'در بازبینی'])
            ->assertSee('G1')
            ->assertSee('G6')
            ->assertSee('data-phase-id="W0"', false)
            ->assertSee('data-task-id="W2-PAY-01"', false)
            ->assertSee('data-feature-id="F03"', false)
            ->assertSee('id="pp-search-input"', false)
            ->assertSee('x-data="progressBoard(', false)
            ->assertSee('type="application/json" id="pp-progress-index"', false)
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('بازکردن جزئیات')
            ->assertSee('بستن جزئیات');
    }

    public function test_curated_progress_keeps_gates_open_and_marks_only_verified_work_done(): void
    {
        $overview = PrototypeProgress::overview();

        $this->assertCount(6, $overview['phases']);
        $this->assertCount(18, $overview['features']);
        $this->assertCount(6, $overview['gates']);
        $this->assertSame(60, $overview['summary']['total']);
        $this->assertSame(8, $overview['summary']['done']);
        $this->assertSame(17, $overview['summary']['active']);
        $this->assertSame(22, $overview['summary']['todo']);
        $this->assertSame(13, $overview['summary']['blocked']);
        $this->assertSame(13, $overview['summary']['done_percent']);

        foreach ($overview['gates'] as $gate) {
            $this->assertNotSame('passed', $gate['status'], $gate['id'].' must not pass without evidence');
            $this->assertContains($gate['status'], ['open', 'blocked']);
        }

        $features = collect($overview['features'])->keyBy('id');
        $this->assertSame('done', $features['F03']['status']);
        $this->assertSame('review', $features['F11']['status']);
        $this->assertSame('review', $features['F17']['status']);

        $tasks = collect($overview['task_index'])->keyBy('id');
        $this->assertSame('done', $tasks['W1-RULES-01']['group']);
        $this->assertSame('active', $tasks['W0-G-02']['group']);
        $this->assertSame('active', $tasks['W1-PEOPLE-01']['group']);
        $this->assertSame('active', $tasks['W1-CONTRACTS-02']['group']);
        $this->assertSame('active', $tasks['W1-IMPORT-03']['group']);
        $this->assertSame('active', $tasks['W2-PAY-01']['group']);
        $this->assertSame('active', $tasks['W2-PAY-04']['group']);
        $this->assertSame('blocked', $tasks['W4-ENV-01']['group']);
    }

    public function test_dashboard_links_to_the_progress_page(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.progress').'"', false);
    }

    public function test_progress_page_is_available_to_a_read_only_accountant(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)
            ->get(route('dashboard.progress'))
            ->assertOk()
            ->assertSee('انجام‌شده')
            ->assertSee('در حال انجام')
            ->assertSee('انجام‌نشده');
    }

    public function test_guest_cannot_view_the_progress_page(): void
    {
        $this->get(route('dashboard.progress'))->assertRedirect(route('login'));
    }
}
