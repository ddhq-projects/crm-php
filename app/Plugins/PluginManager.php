<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Http\Middleware\EnsurePluginEnabled;
use App\Models\Plugin as PluginState;
use App\Support\HookManager;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Discovers plugin manifests, keeps their enabled state in the plugins table
 * and registers the enabled ones with the application.
 */
final class PluginManager
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $manifests = [];

    /**
     * @var array<string, Plugin>
     */
    private array $instances = [];

    /**
     * @var array<string, bool>
     */
    private array $states = [];

    /**
     * @var array<string, bool>
     */
    private array $registered = [];

    /**
     * @var array<int, class-string>
     */
    private array $pages = [];

    /**
     * @var array<int, class-string>
     */
    private array $widgets = [];

    /**
     * @var array<string, string>
     */
    private array $pageOwners = [];

    /**
     * @var array<string, string>
     */
    private array $widgetOwners = [];

    /**
     * @var array<int, string>
     */
    private array $routes = [];

    /**
     * @var array<int, string>
     */
    private array $viewNamespaces = [];

    private bool $discovered = false;

    private bool $booted = false;

    private bool $statesSynchronized = false;

    private ?string $currentPath = null;

    private ?string $currentSlug = null;

    public function __construct(
        private readonly HookManager $hooks,
        private readonly string $pluginsPath,
    ) {}

    /**
     * Register enabled plugins. Safe to call more than once and before the
     * database exists: without a plugins table the manifest default is used.
     */
    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;
        $this->discover();
        $this->synchronizeStates();

        foreach (array_keys($this->manifests) as $slug) {
            if ($this->enabled($slug)) {
                $this->register($slug);
            }
        }
    }

    /**
     * Persist default plugin rows and run first-time activation once the
     * plugins table exists. Called after migrations have run.
     */
    public function synchronize(): void
    {
        $this->boot();

        $this->synchronizeStates();

        foreach (array_keys($this->manifests) as $slug) {
            if ($this->enabled($slug)) {
                $this->register($slug);
            }
        }
    }

    /**
     * Discover fresh manifests and register what is enabled. Used by tests
     * that change the plugin path at runtime.
     */
    public function reload(): void
    {
        $this->booted = false;
        $this->discovered = false;
        $this->statesSynchronized = false;
        $this->manifests = [];
        $this->instances = [];
        $this->states = [];
        $this->registered = [];
        $this->pages = [];
        $this->widgets = [];
        $this->pageOwners = [];
        $this->widgetOwners = [];
        $this->routes = [];
        $this->viewNamespaces = [];
        $this->currentSlug = null;
        $this->currentPath = null;

        $this->boot();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $this->synchronize();

        $plugins = [];

        foreach ($this->manifests as $slug => $manifest) {
            $plugins[] = [
                'slug' => $slug,
                'name' => $manifest['name'] ?? $slug,
                'version' => $manifest['version'] ?? '0.0.0',
                'description' => $manifest['description'] ?? '',
                'author' => $manifest['author'] ?? '',
                'path' => $manifest['path'],
                'enabled' => $this->enabled($slug),
                'loaded' => isset($this->registered[$slug]),
            ];
        }

        return $plugins;
    }

    /**
     * @return array<int, class-string>
     */
    public function pages(): array
    {
        $this->synchronize();

        return $this->pages;
    }

    /**
     * @return array<int, class-string>
     */
    public function widgets(): array
    {
        $this->synchronize();

        return $this->widgets;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function manifest(string $slug): ?array
    {
        $this->boot();

        return $this->manifests[$slug] ?? null;
    }

    public function enabled(string $slug): bool
    {
        if (array_key_exists($slug, $this->states)) {
            return $this->states[$slug];
        }

        if (! $this->hasStateTable()) {
            return (bool) ($this->manifests[$slug]['default_enabled'] ?? false);
        }

        $enabled = PluginState::query()->whereKey($slug)->value('enabled');

        return $this->states[$slug] = $enabled === null
            ? (bool) ($this->manifests[$slug]['default_enabled'] ?? false)
            : (bool) $enabled;
    }

    /**
     * Enable a plugin and run its activation hook. A failed activation is
     * rolled back so a broken plugin never stays enabled.
     */
    public function enable(string $slug): void
    {
        $this->synchronize();
        $plugin = $this->instance($slug);

        $this->persistState($slug, true);

        try {
            $plugin->activate();
        } catch (Throwable $exception) {
            $this->persistState($slug, false);

            throw $exception;
        }

        $this->register($slug);
    }

    public function disable(string $slug): void
    {
        $this->synchronize();

        $this->instance($slug)->deactivate();
        $this->persistState($slug, false);

        $this->pages = array_values(array_filter(
            $this->pages,
            fn (string $page): bool => ($this->pageOwners[$page] ?? null) !== $slug,
        ));
        $this->widgets = array_values(array_filter(
            $this->widgets,
            fn (string $widget): bool => ($this->widgetOwners[$widget] ?? null) !== $slug,
        ));
    }

    /**
     * @return class-string
     */
    public function addPage(string $page): string
    {
        if (! in_array($page, $this->pages, true)) {
            $this->pages[] = $page;
        }

        if ($this->currentSlug !== null) {
            $this->pageOwners[$page] = $this->currentSlug;
        }

        return $page;
    }

    /**
     * @return class-string
     */
    public function addWidget(string $widget): string
    {
        if (! in_array($widget, $this->widgets, true)) {
            $this->widgets[] = $widget;
        }

        if ($this->currentSlug !== null) {
            $this->widgetOwners[$widget] = $this->currentSlug;
        }

        return $widget;
    }

    public function addRoute(string $uri, Closure|array|string $action): void
    {
        if (in_array($uri, $this->routes, true)) {
            return;
        }

        $this->routes[] = $uri;
        $middleware = ['web'];

        if ($this->currentSlug !== null) {
            $middleware[] = EnsurePluginEnabled::class.':'.$this->currentSlug;
        }

        Route::middleware($middleware)->get($uri, $action);
    }

    public function currentPath(): string
    {
        return $this->currentPath ?? $this->pluginsPath;
    }

    public function hooks(): HookManager
    {
        return $this->hooks;
    }

    private function discover(): void
    {
        if ($this->discovered) {
            return;
        }

        $this->discovered = true;

        $manifestFiles = glob(rtrim($this->pluginsPath, DIRECTORY_SEPARATOR).'/*/plugin.php') ?: [];
        sort($manifestFiles);

        foreach ($manifestFiles as $file) {
            /** @var array<string, mixed> $manifest */
            $manifest = require $file;
            $slug = $manifest['slug'] ?? null;

            if (! is_string($slug) || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
                throw new RuntimeException('Invalid plugin slug: '.$file);
            }

            $manifest['path'] = dirname($file);
            $this->registerAutoloader($manifest);
            $this->manifests[$slug] = $manifest;
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function registerAutoloader(array $manifest): void
    {
        $namespace = $manifest['namespace'] ?? null;
        $autoload = $manifest['autoload'] ?? null;

        if (! is_string($namespace) || ! is_string($autoload)) {
            return;
        }

        $directory = $manifest['path'].DIRECTORY_SEPARATOR.trim($autoload, '/\\');

        spl_autoload_register(static function (string $class) use ($namespace, $directory): void {
            if (! str_starts_with($class, $namespace)) {
                return;
            }

            $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($namespace)));
            $path = $directory.DIRECTORY_SEPARATOR.$relative.'.php';

            if (is_file($path)) {
                require_once $path;
            }
        });
    }

    /**
     * Create a state row for every discovered plugin and activate the ones
     * enabled by default. A plugin whose activation fails is left disabled.
     */
    private function synchronizeStates(): void
    {
        if ($this->statesSynchronized || ! $this->hasStateTable()) {
            return;
        }

        $this->statesSynchronized = true;

        foreach ($this->manifests as $slug => $manifest) {
            $plugin = PluginState::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'enabled' => (bool) ($manifest['default_enabled'] ?? false),
                    'updated_at' => now(),
                ],
            );

            if (! $plugin->wasRecentlyCreated || ! $plugin->enabled) {
                continue;
            }

            try {
                $this->instance($slug)->activate();
            } catch (Throwable $exception) {
                $this->persistState($slug, false);

                Log::error('Plugin activation failed during discovery.', [
                    'plugin' => $slug,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function register(string $slug): void
    {
        if (isset($this->registered[$slug])) {
            return;
        }

        $this->currentPath = $this->manifests[$slug]['path'] ?? $this->pluginsPath;
        $this->currentSlug = $slug;

        $this->instance($slug)->register(new PluginContext($this, $this->hooks));

        $this->currentPath = null;
        $this->currentSlug = null;
        $this->registered[$slug] = true;
    }

    private function instance(string $slug): Plugin
    {
        if (isset($this->instances[$slug])) {
            return $this->instances[$slug];
        }

        $manifest = $this->manifests[$slug] ?? null;

        if ($manifest === null) {
            throw new RuntimeException('Plugin not found: '.$slug);
        }

        if (isset($manifest['class_file'])) {
            $classFile = $manifest['path'].DIRECTORY_SEPARATOR.ltrim((string) $manifest['class_file'], '/\\');

            if (is_file($classFile)) {
                require_once $classFile;
            }
        }

        $class = $manifest['class'] ?? null;

        if (! is_string($class) || ! class_exists($class)) {
            throw new RuntimeException('Plugin class not found: '.$slug);
        }

        $plugin = new $class;

        if (! $plugin instanceof Plugin) {
            throw new RuntimeException('Plugin must implement '.Plugin::class.': '.$slug);
        }

        return $this->instances[$slug] = $plugin;
    }

    private function persistState(string $slug, bool $enabled): void
    {
        if (! $this->hasStateTable()) {
            $this->states[$slug] = $enabled;

            return;
        }

        PluginState::query()->updateOrCreate(
            ['slug' => $slug],
            ['enabled' => $enabled, 'updated_at' => now()],
        );

        $this->states[$slug] = $enabled;
    }

    private function hasStateTable(): bool
    {
        return Schema::hasTable('plugins');
    }
}
