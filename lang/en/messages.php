<?php

/*
|--------------------------------------------------------------------------
| Content Catalog API admin translations
|--------------------------------------------------------------------------
|
| Texts of the settings page under Plugins → Content Catalog API. The API
| itself always answers in English.
|
*/

return [

    'access' => [
        'heading' => 'Access',
        'description' => 'The API is disabled by default. Enable it only while an integration needs access.',
        'enabled' => 'Enable Content Catalog API',
        'enabled_hint' => 'A valid API key is always required.',
        'turn_off_after' => 'Turn off after',
        'turn_off_after_hint' => 'Counts from when you enable the API.',
        'hours' => 'hours',
        'turns_off_in' => 'Turns off in',
        'turned_off' => 'The API has been turned off.',
        'until' => '(at :time)',
    ],

    'key' => [
        'heading' => 'API key',
        'description' => 'Requests must send this key. Rotating it invalidates the previous key immediately.',
        'current' => 'Current API key',
        'ends_in' => 'Ends in :digits',
        'none' => 'No API key has been created yet.',
        'last_rotated' => 'Last rotated',
        'never' => 'Never',
    ],

    'new_key' => [
        'heading' => 'New API key',
        'description' => 'Copy this key now. It is stored only as a hash and cannot be recovered later.',
        'copy' => 'Copy API key',
    ],

    'instructions' => [
        'heading' => 'Instructions for AI',
        'description' => 'Give these instructions to Claude or another AI assistant, together with the API key.',
        'copy' => 'Copy instructions',
        'text' => "You can read and edit the content of :site (:url) through its Content Catalog API.\n\nBase URL: :base\nHeaders: Authorization: Bearer <API key>, Accept: application/json. I will give you the key separately.\n\nStart with GET :base for an overview. Create new pages with \"is_active\": false so I can review them, and ask me before you replace existing content.",
    ],

    'logs' => [
        'heading' => 'API usage logs',
        'description' => 'Successful authenticated requests. Raw API keys are never stored.',
        'used_at' => 'Used at',
        'purpose' => 'Purpose',
        'operation' => 'What',
        'api_key' => 'API key',
        'ip_address' => 'IP address',
        'user_agent' => 'User agent',
    ],

    'actions' => [
        'rotate' => 'Rotate API key',
        'rotate_confirmation' => 'The existing key stops working immediately.',
        'save' => 'Save settings',
        'copied' => 'Copied',
    ],

    'notifications' => [
        'saved' => 'Content Catalog API settings saved',
        'rotated' => 'API key rotated',
        'rotated_body' => 'Copy the new key now. It will not be shown again.',
    ],

];
