<?php

declare(strict_types=1);

namespace FailingPlugin;

use App\Plugins\Plugin;
use App\Plugins\PluginContext;
use RuntimeException;

final class FailingPlugin implements Plugin
{
    public function register(PluginContext $context): void
    {
        //
    }

    public function activate(): void
    {
        throw new RuntimeException('Activation deliberately failed.');
    }

    public function deactivate(): void
    {
        //
    }
}
