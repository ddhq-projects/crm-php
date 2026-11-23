<?php

declare(strict_types=1);
use FailingPlugin\FailingPlugin;

return [
    'slug' => 'failing-plugin',
    'name' => 'Failing plugin',
    'version' => '1.0.0',
    'description' => 'Always fails to activate.',
    'author' => 'Test suite',
    'namespace' => 'FailingPlugin\\',
    'autoload' => 'src/',
    'class' => FailingPlugin::class,
    'class_file' => 'src/FailingPlugin.php',
    'default_enabled' => false,
];
