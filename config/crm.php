<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Plugin directory
    |--------------------------------------------------------------------------
    |
    | Plugins are trusted PHP packages discovered from this directory. Each
    | plugin provides a plugin.php manifest. Tests point this elsewhere so a
    | fixture plugin never touches the installed plugin set.
    |
    */

    'plugins_path' => env('CRM_PLUGINS_PATH', base_path('plugins')),

];
