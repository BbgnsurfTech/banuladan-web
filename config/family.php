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

    // Whether people who ask to join may look for their own name once their email is confirmed. They see names only, but of the whole family.
    'choosing' => false,

    // Who has to use two-step sign-in: none, admins, or deciders (also custodians and elders). Everybody may.
    'two_step' => 'none',

    // Days within which a question on the privacy page is answered, and whom people can also speak to.
    'privacy_days' => 30,
    'privacy_contact' => '',

    // Whether members can advertise what they sell or do.
    'market' => true,

    // In the market: asking the whole family for something, and buying together.
    'wants' => true,
    'joint_buys' => true,

    // Whether members can write about their work, education and skills, and find each other by them.
    'directory' => true,

    // Whether members are asked if they have work. Those who care for their house see the answers on the page "Who has work".
    'employment' => true,

    // Whether members can share jobs, scholarships and training, and ask an experienced relative to guide them.
    'opportunities' => true,

    // Whether members can suggest what this site should do, by typing or speaking, and see the suggestions of others.
    'ideas' => true,

    // Whether visitors without an account can read the page Credits, with the names on it. Otherwise only members can.
    'credits_open' => true,

    // Whether the site keeps the book of a support fund. Off until the elders of the family agree. It records, it moves no money.
    'fund' => false,
    'currency' => '₦',

    // What a family book costs, by how much of the family is in it, and for how many days it can be downloaded after paying. 0 is free.
    'book' => ['whole' => 1000, 'branch' => 500, 'house' => 500, 'days' => 30],

    // The account where the payments arrive. The key is typed on the page "Paid family books" and stored encrypted.
    'paystack' => ['key' => null, 'currency' => 'NGN'],

    // Whether the tree and the pages of people show who belongs to the family through their mother.
    'through' => true,

    // Whether members can save or share the family tree as a picture or a PDF. Such a file leaves the site, with names on it.
    'tree_export' => true,

    // Whether members see the open questions about the record, and can answer them.
    'office' => true,

    // Whether members can share news, gatherings and old photographs.
    'news' => true,

    // Whether members can keep what the elders tell in their own voice. In MB: one recording, and all of them together.
    'voices' => true,
    'voices_size' => 30,
    'voices_space' => 1000,

    // What the AI helper is called towards members, and the same name in Ajami. Administration, AI help changes both.
    'helper' => env('FAMILY_HELPER', 'Ladani'),
    'helper_ajami' => env('FAMILY_HELPER_AJAMI', 'لَادَنِ'),

    // Whether members can ask the AI about the family, once a service is connected, and how often each of them on one day.
    'ask' => true,
    'ask_limit' => 20,

    // How often all members together can use the AI on one day, to keep the cost down. 0 means without a limit.
    'ask_limit_all' => 0,

    // For how many days a member can read earlier conversations with the AI helper again. 0 means that none are kept.
    'ask_keep' => 365,

    // Whether the face of the AI helper stands as a round button in the corner of every page and opens the same chat there.
    'ask_button' => true,

    // What the family calls its relatives, in its own language. The page shows it next to the English word. Empty means English only.
    'words' => [
        'father' => 'uba', 'mother' => 'uwa',
        'fathers_brother' => 'Baba', 'fathers_sister' => 'Gwaggo', 'mothers_brother' => 'Kawu', 'mothers_sister' => 'Inna',
        'grandparent' => 'Kaka',
        'brother' => "ɗan'uwa", 'sister' => "'yar'uwa",
        'son' => 'ɗa', 'daughter' => "'ya",
        'brothers_son' => "ɗan ɗan'uwa", 'brothers_daughter' => "'yar ɗan'uwa", 'sisters_son' => "ɗan 'yar'uwa", 'sisters_daughter' => "'yar 'yar'uwa",
        'grandchild' => 'jika', 'great_grandchild' => 'tattaɓa kunne',
        'husband' => 'miji', 'wife' => 'mata',
    ],

    // Put before a local phone number that starts with 0, so that it also works in WhatsApp.
    'calling_code' => env('FAMILY_CALLING_CODE', '234'),

    // Which emails are sent, and which roles hear about a new request.
    'notify' => [
        'join' => true,
        'join_roles' => ['custodian', 'elder', 'admin'],
        'suggestion' => true,
        'decision' => true,
        'market' => true,
        'guidance' => true,
        'backup_failed' => true,
        'update' => true,
    ],

    // One email a week with what is new, for every member who did not switch it off. The day: 0 is Sunday, 5 is Friday.
    'weekly' => true,
    'weekly_day' => 5,
    // How many of these emails at most in one hour, because a shared server refuses more.
    'weekly_hourly' => 40,

    // Whether members can get notifications on their phones. The site makes its own pair of keys for it and keeps them encrypted among the settings.
    'push' => true,
    // Nothing comes at night. From this hour until that hour, in the family's time zone.
    'push_quiet_from' => 22,
    'push_quiet_to' => 7,
    'push_keys' => null,

    'backups' => [
        'every' => 'week', // never, day or week
        'keep' => 8,
    ],

    // Only a public repository whose tests make the releases. Not on the site's settings pages on purpose.
    'repository' => env('FAMILY_REPOSITORY', 'BbgnsurfTech/banuladan-web'),

    'ai' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-6'),
        // Chosen on the site: the provider, its address, the key and the model, always saved together.
        'service' => null,
        // OpenAI writes down speech with a model of its own.
        'writes_down' => 'gpt-transcribe',
        'providers' => [
            'openrouter' => ['name' => 'OpenRouter', 'url' => 'https://openrouter.ai/api/v1', 'model' => 'openrouter/auto', 'keys' => 'https://openrouter.ai/settings/keys'],
            'anthropic' => ['name' => 'Anthropic (Claude)', 'url' => 'https://api.anthropic.com', 'model' => 'claude-opus-5-6', 'keys' => 'https://platform.claude.com/settings/keys'],
            'openai' => ['name' => 'OpenAI (ChatGPT)', 'url' => 'https://api.openai.com/v1', 'model' => 'gpt-6.2-sol', 'keys' => 'https://platform.openai.com/api-keys'],
            'gemini' => ['name' => 'Google Gemini', 'url' => 'https://generativelanguage.googleapis.com/v1beta/openai', 'model' => 'gemini-3.8-flash', 'keys' => 'https://aistudio.google.com/apikey'],
            // Any other service that answers like OpenAI at /chat/completions.
            'other' => ['name' => null, 'url' => '', 'model' => '', 'keys' => null],
        ],
        'models' => ['claude-opus-5-6' => 'Claude Opus 5.6', 'claude-sonnet-5-6' => 'Claude Sonnet 5.6', 'claude-haiku-5-5' => 'Claude Haiku 5.5'],
    ],
];
