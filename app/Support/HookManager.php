<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A small event and filter bus with priorities.
 *
 * Plugins use it instead of the old Crm\Core\HookManager: a lower priority
 * runs earlier and listeners with the same priority keep their registration
 * order, exactly like the documented legacy behaviour.
 */
final class HookManager
{
    /**
     * @var array<string, array<int, array{callback: callable, priority: int, sequence: int}>>
     */
    private array $actions = [];

    /**
     * @var array<string, array<int, array{callback: callable, priority: int, sequence: int}>>
     */
    private array $filters = [];

    private int $sequence = 0;

    public function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        $this->actions[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'sequence' => $this->sequence++,
        ];
    }

    public function listen(string $event, callable $listener, int $priority = 10): void
    {
        $this->addAction($event, $listener, $priority);
    }

    public function doAction(string $hook, mixed ...$arguments): void
    {
        foreach ($this->callbacks($this->actions, $hook) as $callback) {
            $callback(...$arguments);
        }
    }

    public function dispatch(string $event, mixed ...$payload): void
    {
        $this->doAction($event, ...$payload);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        $this->filters[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'sequence' => $this->sequence++,
        ];
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$arguments): mixed
    {
        foreach ($this->callbacks($this->filters, $hook) as $callback) {
            $value = $callback($value, ...$arguments);
        }

        return $value;
    }

    /**
     * @param  array<string, array<int, array{callback: callable, priority: int, sequence: int}>>  $registry
     * @return array<int, callable>
     */
    private function callbacks(array $registry, string $hook): array
    {
        $callbacks = $registry[$hook] ?? [];

        usort($callbacks, static fn (array $first, array $second): int => [$first['priority'], $first['sequence']] <=> [$second['priority'], $second['sequence']]
        );

        return array_column($callbacks, 'callback');
    }
}
