<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Providers\Filament\MainPanelProvider;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MainPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_panel_provider_was_renamed_without_moving_the_panel(): void
    {
        $this->assertTrue(class_exists(MainPanelProvider::class));
        $this->assertFalse(class_exists('App\Providers\Filament\AdminPanelProvider'));

        $panel = Filament::getPanel('admin');

        $this->assertSame('admin', $panel->getId());
        $this->assertSame('', $panel->getPath());
    }

    public function test_the_panel_uses_the_custom_theme_that_styles_plugin_views(): void
    {
        foreach (['admin', 'settings'] as $panelId) {
            $theme = Filament::getPanel($panelId)->getViteTheme();

            $this->assertSame('resources/css/filament/admin/theme.css', $theme);
            $this->assertFileExists(base_path($theme));

            $contents = (string) file_get_contents(base_path($theme));

            foreach (['vendor/filament/filament/resources/css/theme.css', 'relaticle/flowforge/resources/views', 'relaticle/comments/resources/views', 'plugins/'] as $source) {
                $this->assertStringContainsString($source, $contents);
            }
        }
    }

    public function test_existing_urls_keep_working(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/')->assertOk();
        $this->actingAs($admin)->get('/cases')->assertOk();
        $this->actingAs($admin)->get('/boards')->assertOk();
        $this->actingAs($admin)->get('/login')->assertRedirect();
    }

    public function test_package_migrations_create_their_tables_and_can_run_again(): void
    {
        foreach (['activity_log', 'comments', 'comment_mentions', 'comment_reactions', 'comment_subscriptions', 'boards', 'board_case'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $this->artisan('migrate')->assertSuccessful();

        $this->assertTrue(Schema::hasTable('activity_log'));
    }

    public function test_the_timeline_index_exists_on_the_activity_log(): void
    {
        $this->assertTrue(Schema::hasIndex('activity_log', 'activity_log_subject_created_at_index'));
    }
}
