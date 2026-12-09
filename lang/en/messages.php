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
        'description' => 'Applies to your API key only. The API is disabled by default; enable it only while an integration needs access.',
        'enabled' => 'Enable the API for my key',
        'enabled_hint' => 'Keys of other admins have their own switch.',
        'turn_off_after' => 'Turn off after',
        'turn_off_after_hint' => 'Counts from when you enable the API.',
        'hours' => 'hours',
        'turns_off_in' => 'Turns off in',
        'turned_off' => 'The API has been turned off.',
    ],

    'key' => [
        'heading' => 'API key',
        'description' => 'Your own key. Every admin has one; the request log shows whose key was used. Rotating it invalidates your previous key immediately.',
        'current' => 'Your API key',
        'ends_in' => 'Ends in :digits',
        'none' => 'You have no API key yet.',
        'created_at' => 'Created',
        'last_used' => 'Last used',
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
        'user' => 'User',
        'api_key' => 'API key',
        'ip_address' => 'IP address',
        'user_agent' => 'User agent',
        'from' => 'From',
        'until' => 'Until',
    ],

    'operations' => [
        'read' => 'Content read',
        'plugins_read' => 'Plugins read',
        'resource_read' => 'Plugin data read',
        'page_create' => 'Page created',
        'page_replace' => 'Page replaced',
        'page_update' => 'Page updated',
        'resource_create' => 'Plugin data created',
        'resource_replace' => 'Plugin data replaced',
        'resource_update' => 'Plugin data updated',
        'media_create' => 'Image uploaded',
    ],

    'actions' => [
        'create' => 'Create API key',
        'rotate' => 'Rotate API key',
        'rotate_confirmation' => 'Your existing key stops working immediately.',
        'revoke' => 'Revoke API key',
        'revoke_confirmation' => 'Your key stops working immediately. Keys of other admins keep working.',
        'save' => 'Save settings',
        'copied' => 'Copied',
    ],

    'notifications' => [
        'saved' => 'Content Catalog API settings saved',
        'rotated' => 'API key created',
        'rotated_body' => 'Copy the new key now. It will not be shown again.',
        'revoked' => 'API key revoked',
    ],

];
