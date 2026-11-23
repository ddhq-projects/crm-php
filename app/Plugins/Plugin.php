<?php

declare(strict_types=1);

namespace App\Plugins;

/**
 * The contract every CRM plugin implements.
 *
 * register() runs on every request while the plugin is enabled. activate()
 * runs once when the plugin is enabled and deactivate() when it is disabled.
 */
interface Plugin
{
    public function register(PluginContext $context): void;

    public function activate(): void;

    public function deactivate(): void;
}
