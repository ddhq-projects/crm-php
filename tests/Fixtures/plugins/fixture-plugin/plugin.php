<?php

declare(strict_types=1);
use FixturePlugin\FixturePlugin;

return [
    'slug' => 'fixture-plugin',
    'name' => 'Fixture plugin',
    'version' => '1.2.3',
    'description' => 'Exercises the plugin contract in tests.',
    'author' => 'Test suite',
    'namespace' => 'FixturePlugin\\',
    'autoload' => 'src/',
    'class' => FixturePlugin::class,
    'class_file' => 'src/FixturePlugin.php',
    'default_enabled' => false,
];
