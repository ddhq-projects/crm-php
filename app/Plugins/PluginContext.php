<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Support\HookManager;
use Closure;
use Illuminate\Support\Facades\View;

/**
 * Everything a plugin may touch: events, filters, actions, Filament pages and
 * widgets, web routes and Blade view namespaces.
 */
final class PluginContext
{
    public function __construct(
        private readonly PluginManager $manager,
        private readonly HookManager $hooks,
    ) {}

    public function listen(string $event, callable $listener, int $priority = 10): void
    {
        $this->hooks->listen($event, $listener, $priority);
    }

    public function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        $this->hooks->addAction($hook, $callback, $priority);
    }

    public function doAction(string $hook, mixed ...$arguments): void
    {
        $this->hooks->doAction($hook, ...$arguments);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        $this->hooks->addFilter($hook, $callback, $priority);
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$arguments): mixed
    {
        return $this->hooks->applyFilters($hook, $value, ...$arguments);
    }

    /**
     * @param  class-string  $page
     */
    public function page(string $page): void
    {
        $this->manager->addPage($page);
    }

    /**
     * @param  class-string  $widget
     */
    public function widget(string $widget): void
    {
        $this->manager->addWidget($widget);
    }

    public function route(string $uri, Closure|array|string $action): void
    {
        $this->manager->addRoute($uri, $action);
    }

    public function viewNamespace(string $namespace, string $path): void
    {
        View::addNamespace($namespace, $path);
    }

    public function hooks(): HookManager
    {
        return $this->hooks;
    }

    public function path(): string
    {
        return $this->manager->currentPath();
    }
}
