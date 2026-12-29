<?php

/*
 | Everything that changes from one family to another lives here or in the
 | database, never in the code. Do not put relatives' names in this file.
 */
return [
    'name' => env('FAMILY_NAME', 'Example'),

    'locales' => [
        'en' => ['label' => 'English', 'dir' => 'ltr'],
        'ha' => ['label' => 'Hausa', 'dir' => 'ltr'],
        'ha-Arab' => ['label' => 'عَجَمِ', 'dir' => 'rtl'],
    ],
];
