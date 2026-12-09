<?php

/*
|--------------------------------------------------------------------------
| Vertalingen van de Content Catalog API-beheerpagina
|--------------------------------------------------------------------------
|
| Zie lang/en/messages.php voor de toelichting bij deze sleutels.
|
*/

return [

    'access' => [
        'heading' => 'Toegang',
        'description' => 'Geldt alleen voor jouw API-key. De API staat standaard uit; zet hem alleen aan zolang een koppeling toegang nodig heeft.',
        'enabled' => 'API aanzetten voor mijn key',
        'enabled_hint' => 'De keys van andere beheerders hebben hun eigen schakelaar.',
        'turn_off_after' => 'Uitzetten na',
        'turn_off_after_hint' => 'Telt vanaf het moment dat je de API aanzet.',
        'hours' => 'uur',
        'turns_off_in' => 'Gaat uit over',
        'turned_off' => 'De API is uitgezet.',
    ],

    'key' => [
        'heading' => 'API-key',
        'description' => 'Je eigen key. Elke beheerder heeft er een; het verzoekenlog laat zien wiens key gebruikt is. Roteren maakt je vorige key direct ongeldig.',
        'current' => 'Jouw API-key',
        'ends_in' => 'Eindigt op :digits',
        'none' => 'Je hebt nog geen API-key.',
        'created_at' => 'Aangemaakt',
        'last_used' => 'Laatst gebruikt',
        'never' => 'Nooit',
    ],

    'new_key' => [
        'heading' => 'Nieuwe API-key',
        'description' => 'Kopieer deze key nu. Hij wordt alleen als hash opgeslagen en is later niet terug te halen.',
        'copy' => 'API-key kopiëren',
    ],

    'instructions' => [
        'heading' => 'Instructies voor AI',
        'description' => 'Geef deze instructies samen met de API-key aan Claude of een andere AI-assistent.',
        'copy' => 'Instructies kopiëren',
        'text' => "Je kunt de content van :site (:url) lezen en bewerken via de Content Catalog API.\n\nBasis-URL: :base\nHeaders: Authorization: Bearer <API-key>, Accept: application/json. De key geef ik je apart.\n\nBegin met GET :base voor een overzicht. Maak nieuwe pagina's aan met \"is_active\": false, zodat ik ze kan nakijken, en vraag het me voordat je bestaande content vervangt.",
    ],

    'logs' => [
        'heading' => 'API-gebruikslog',
        'description' => 'Geslaagde geauthenticeerde verzoeken. Volledige API-keys worden nooit opgeslagen.',
        'used_at' => 'Gebruikt op',
        'purpose' => 'Doel',
        'operation' => 'Wat',
        'user' => 'Gebruiker',
        'api_key' => 'API-key',
        'ip_address' => 'IP-adres',
        'user_agent' => 'User-agent',
        'from' => 'Vanaf',
        'until' => 'Tot en met',
    ],

    'operations' => [
        'read' => 'Content gelezen',
        'plugins_read' => 'Plugins gelezen',
        'resource_read' => 'Plugingegevens gelezen',
        'page_create' => 'Pagina aangemaakt',
        'page_replace' => 'Pagina vervangen',
        'page_update' => 'Pagina bijgewerkt',
        'resource_create' => 'Plugingegevens aangemaakt',
        'resource_replace' => 'Plugingegevens vervangen',
        'resource_update' => 'Plugingegevens bijgewerkt',
        'media_create' => 'Afbeelding geüpload',
    ],

    'actions' => [
        'create' => 'API-key aanmaken',
        'rotate' => 'API-key roteren',
        'rotate_confirmation' => 'Je huidige key werkt direct niet meer.',
        'revoke' => 'API-key intrekken',
        'revoke_confirmation' => 'Je key werkt direct niet meer. De keys van andere beheerders blijven werken.',
        'save' => 'Instellingen opslaan',
        'copied' => 'Gekopieerd',
    ],

    'notifications' => [
        'saved' => 'Instellingen van de Content Catalog API opgeslagen',
        'rotated' => 'API-key aangemaakt',
        'rotated_body' => 'Kopieer de nieuwe key nu. Hij wordt niet nog een keer getoond.',
        'revoked' => 'API-key ingetrokken',
    ],

];
