<?php

declare(strict_types=1);
use DealActivity\DealActivityPlugin;

return [
    'slug' => 'deal-activity',
    'name' => 'Activity Log',
    'version' => '1.0.0',
    'description' => 'Records customers, contacts, users and case events on the dashboard.',
    'author' => 'CRM PHP',
    'namespace' => 'DealActivity\\',
    'autoload' => 'src/',
    'class' => DealActivityPlugin::class,
    'class_file' => 'src/DealActivityPlugin.php',
    'default_enabled' => true,
];
