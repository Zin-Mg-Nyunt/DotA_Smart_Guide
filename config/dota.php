<?php

$dataPath = (string) env('DOTA_DATA_PATH', 'storage/app/KNOWLEDGE_DATA');

return [

    /*
    | Location of the read-only knowledge package. A relative path is resolved
    | from the project root.
    */
    'data_path' => str_starts_with($dataPath, DIRECTORY_SEPARATOR) ? $dataPath : base_path($dataPath),

    /*
    | Attribute icons, copied by dota:import, relative to the public folder.
    */
    'attribute_icons' => [
        'STR' => 'icons/attributes/str.png',
        'AGI' => 'icons/attributes/agi.png',
        'INT' => 'icons/attributes/int.png',
    ],

    /*
    | Public folder that dota:import copies hero and item icons into. The
    | icons are game art and are git-ignored.
    */
    'icons_path' => public_path('icons'),

    /*
    | Supported map versions, keyed by version code, in display order.
    | dota:import writes them to the game_versions table.
    */
    'versions' => [
        '6.83se' => ['label' => '6.83se'],
        '6.78c-ai-1.4e' => ['label' => '6.78c AI'],
    ],

    'default_version' => '6.83se',

    'locales' => ['my', 'en'],

    'default_locale' => 'my',

    'admin_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_EMAILS', '')),
    ))),

];
