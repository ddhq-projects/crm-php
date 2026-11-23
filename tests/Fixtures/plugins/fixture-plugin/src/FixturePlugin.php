<?php

declare(strict_types=1);

namespace FixturePlugin;

use App\Models\CrmCase;
use App\Plugins\Plugin;
use App\Plugins\PluginContext;
use FixturePlugin\Filament\FixturePage;
use FixturePlugin\Filament\FixtureWidget;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

final class FixturePlugin implements Plugin
{
    /**
     * @var array<int, string>
     */
    public static array $events = [];

    public static bool $activated = false;

    public static bool $deactivated = false;

    public function register(PluginContext $context): void
    {
        $context->listen('case.created', function (CrmCase $case): void {
            self::$events[] = 'late';
        }, 30);

        $context->listen('case.created', function (CrmCase $case): void {
            self::$events[] = 'early';
        }, 10);

        $context->addFilter('fixture.value', fn (string $value): string => $value.'-p20', 20);
        $context->addFilter('fixture.value', fn (string $value): string => $value.'-p5', 5);

        $context->addAction('fixture.action', function (string $value): void {
            self::$events[] = 'action:'.$value;
        });

        $context->viewNamespace('fixture', dirname(__DIR__).'/views');

        $context->route('/fixture-plugin-route', fn () => view('fixture::page'));

        $context->page(FixturePage::class);
        $context->widget(FixtureWidget::class);
    }

    public function activate(): void
    {
        if (Schema::hasTable('fixture_table')) {
            return;
        }

        Schema::create('fixture_table', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        self::$activated = true;
    }

    public function deactivate(): void
    {
        self::$deactivated = true;
    }
}
