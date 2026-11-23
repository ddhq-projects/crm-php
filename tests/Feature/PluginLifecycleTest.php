<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CrmCase;
use App\Models\User;
use App\Plugins\PluginManager;
use FixturePlugin\Filament\FixturePage;
use FixturePlugin\Filament\FixtureWidget;
use FixturePlugin\FixturePlugin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PluginLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private PluginManager $plugins;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        config(['crm.plugins_path' => base_path('tests/Fixtures/plugins')]);
        $this->app->forgetInstance(PluginManager::class);

        $this->plugins = $this->app->make(PluginManager::class);
        $this->plugins->reload();

        FixturePlugin::$events = [];
        FixturePlugin::$activated = false;
        FixturePlugin::$deactivated = false;
    }

    public function test_disabled_plugin_is_not_registered(): void
    {
        $this->assertFalse($this->plugins->enabled('fixture-plugin'));
        $this->assertSame([], $this->plugins->pages());
        $this->get('/fixture-plugin-route')->assertNotFound();
    }

    public function test_enable_runs_activation_and_registers_every_extension_point(): void
    {
        $this->plugins->enable('fixture-plugin');

        $this->assertTrue($this->plugins->enabled('fixture-plugin'));
        $this->assertTrue(FixturePlugin::$activated);
        $this->assertTrue(Schema::hasTable('fixture_table'));

        CrmCase::factory()->create();

        $this->assertSame(['early', 'late'], FixturePlugin::$events);

        $this->assertSame('value-p5-p20', $this->plugins->hooks()->applyFilters('fixture.value', 'value'));

        $this->plugins->hooks()->doAction('fixture.action', 'run');
        $this->assertContains('action:run', FixturePlugin::$events);

        $this->get('/fixture-plugin-route')
            ->assertOk()
            ->assertSee('fixture route');

        $this->assertContains(FixturePage::class, $this->plugins->pages());
        $this->assertContains(FixtureWidget::class, $this->plugins->widgets());
        $this->assertSame('fixture-page', FixturePage::getSlug());
        $this->assertSame('Fixture', FixturePage::getNavigationLabel());
        $this->assertTrue(FixturePage::shouldRegisterNavigation());
        $this->assertTrue(FixturePage::canAccess());
        $this->assertTrue(FixtureWidget::canView());
    }

    public function test_disable_keeps_data_but_removes_the_extension_points(): void
    {
        $this->plugins->enable('fixture-plugin');
        $this->assertTrue(Schema::hasTable('fixture_table'));

        $this->plugins->disable('fixture-plugin');

        $this->assertTrue(FixturePlugin::$deactivated);
        $this->assertFalse($this->plugins->enabled('fixture-plugin'));
        $this->assertFalse((bool) \DB::table('plugins')->where('slug', 'fixture-plugin')->value('enabled'));
        $this->assertTrue(Schema::hasTable('fixture_table'));

        $this->assertNotContains(FixturePage::class, $this->plugins->pages());
        $this->assertNotContains(FixtureWidget::class, $this->plugins->widgets());

        $this->get('/fixture-plugin-route')->assertNotFound();
        $this->assertFalse(FixtureWidget::canView());
    }

    public function test_failed_activation_rolls_the_state_back(): void
    {
        try {
            $this->plugins->enable('failing-plugin');
            $this->fail('Activation should have thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Activation deliberately failed.', $exception->getMessage());
        }

        $this->assertFalse($this->plugins->enabled('failing-plugin'));
        $this->assertFalse((bool) \DB::table('plugins')->where('slug', 'failing-plugin')->value('enabled'));
    }
}
