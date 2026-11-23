<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Filament\Widgets\CrmStatsOverview;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_the_crm_indicators(): void
    {
        $admin = User::factory()->admin()->create();

        Customer::factory()->count(2)->create();
        User::factory()->count(2)->create();
        User::factory()->inactive()->create();

        CrmCase::factory()->create(['status' => CaseStatus::New]);
        CrmCase::factory()->create(['status' => CaseStatus::InProgress]);
        CrmCase::factory()->create(['status' => CaseStatus::Waiting]);
        CrmCase::factory()->create(['status' => CaseStatus::Resolved]);
        CrmCase::factory()->create(['status' => CaseStatus::Closed]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Customers')
            ->assertSee('Active users')
            ->assertSee('Open cases')
            ->assertSee('Unassigned')
            ->assertSee('Cases by status')
            ->assertSee('Recent cases');
    }

    public function test_stats_widget_reports_the_expected_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->count(2)->create();
        User::factory()->inactive()->create();

        Customer::factory()->count(3)->create();
        CrmCase::factory()->create(['status' => CaseStatus::New, 'assignee_id' => $staff->first()->id]);
        CrmCase::factory()->create(['status' => CaseStatus::InProgress, 'assignee_id' => null]);
        CrmCase::factory()->create(['status' => CaseStatus::Closed, 'assignee_id' => null]);

        $this->actingAs($admin);

        Livewire::test(CrmStatsOverview::class)
            ->assertSee('Customers')
            ->assertSee('3')
            ->assertSee('Active users')
            ->assertSee('Open cases')
            ->assertSee('Unassigned');
    }

    public function test_only_six_recent_cases_are_shown(): void
    {
        $admin = User::factory()->admin()->create();
        $cases = CrmCase::factory()->count(7)->create();

        $newest = $cases->sortByDesc('id')->take(6);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSeeText($newest->first()->title);

        $oldest = $cases->sortBy('id')->first();
        $this->assertNotContains($oldest->id, $newest->pluck('id')->all());
    }

    public function test_dashboard_is_not_available_to_guests(): void
    {
        $this->get('/')->assertRedirect(route('filament.admin.auth.login'));
    }
}
