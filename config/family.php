<?php

/*
|--------------------------------------------------------------------------
| What another family would change
|--------------------------------------------------------------------------
|
| The platform can be used by other families. Nothing in the code should
| name this family or depend on it, only this file and .env. Most of these
| can also be changed by an administrator on the site (see Settings).
|
*/
return [
    'name' => env('FAMILY_NAME', 'Example'),

    'locales' => [
        'en' => ['label' => 'English', 'dir' => 'ltr'],
        'ha' => ['label' => 'Hausa', 'dir' => 'ltr'],
        'ha-Arab' => ['label' => 'عَجَمِ', 'dir' => 'rtl'],
    ],

    // Times are stored in UTC and shown in this time zone.
    'timezone' => env('FAMILY_TIMEZONE', 'Africa/Lagos'),

    // Whether someone without an invitation may ask to join.
    'joining' => true,

    // Which emails are sent, and which roles hear about a new request.
    'notify' => [
        'join' => true,
        'join_roles' => ['custodian', 'elder', 'admin'],
        'suggestion' => true,
        'decision' => true,
        'backup_failed' => true,
        'update' => true,
    ],

    'backups' => [
        'every' => 'week', // never, day or week
        'keep' => 8,
    ],

    // Only a public repository whose tests make the releases. Not on the site's settings pages on purpose.
    'repository' => env('FAMILY_REPOSITORY', 'BbgnsurfTech/banuladan-web'),

    'ai' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-6'),
        'models' => ['claude-opus-5-6' => 'Claude Opus 5.6', 'claude-sonnet-5-6' => 'Claude Sonnet 5.6', 'claude-haiku-5-5' => 'Claude Haiku 5.5'],
    ],
];
