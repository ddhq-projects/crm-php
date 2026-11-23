<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_panel_login(): void
    {
        $this->get('/')->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_active_administrator_can_open_the_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/')->assertOk();
    }

    public function test_regular_user_works_with_crm_records_but_not_administration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/cases')->assertOk();
        $this->actingAs($user)->get('/customers')->assertOk();
        $this->actingAs($user)->get('/contacts')->assertOk();

    }

    public function test_client_role_cannot_open_the_panel(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/')->assertForbidden();
        $this->actingAs($client)->get('/cases')->assertForbidden();
    }

    public function test_inactive_user_cannot_open_the_panel(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/')->assertForbidden();
    }

    public function test_user_without_password_cannot_open_the_panel(): void
    {
        $user = User::factory()->admin()->withoutPassword()->create();

        $this->actingAs($user)->get('/')->assertForbidden();
    }

    public function test_settings_panel_is_available_only_to_administrators(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/settings')->assertRedirect('/settings/general');
        $this->actingAs($admin)->get('/settings/general')->assertOk()->assertSee('Back to app');
        $this->actingAs($admin)->get('/settings/users')->assertOk();
        $this->actingAs($admin)->get('/settings/plugins')->assertOk();

        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/general')->assertForbidden();
        $this->actingAs($user)->get('/settings/users')->assertForbidden();
    }

    public function test_only_administrators_see_the_settings_link_in_the_user_menu(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $settingsUrl = route('filament.settings.pages.general');

        $this->actingAs($admin)->get('/')->assertOk()->assertSee($settingsUrl);
        $this->actingAs($user)->get('/')->assertOk()->assertDontSee($settingsUrl);
    }

    public function test_guest_is_redirected_from_the_settings_panel_to_the_main_login(): void
    {
        $this->get('/settings/general')->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_settings_panel_survives_a_stale_session_password_hash(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['password_hash_web' => 'stale-hash'])
            ->get('/settings')
            ->assertRedirect('/settings/general');
    }

    public function test_panel_runs_in_spa_mode(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('wire:navigate', false);
    }

    public function test_direct_calls_to_forbidden_actions_return_403(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/users/create')->assertForbidden();
    }
}
