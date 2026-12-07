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
        'description' => 'De API staat standaard uit. Zet hem alleen aan zolang een koppeling toegang nodig heeft.',
        'enabled' => 'Content Catalog API aanzetten',
        'enabled_hint' => 'Er is altijd een geldige API-key nodig.',
        'turn_off_after' => 'Uitzetten na',
        'turn_off_after_hint' => 'Telt vanaf het moment dat je de API aanzet.',
        'hours' => 'uur',
        'turns_off_in' => 'Gaat uit over',
        'turned_off' => 'De API is uitgezet.',
        'until' => '(op :time)',
    ],

    'key' => [
        'heading' => 'API-key',
        'description' => 'Verzoeken moeten deze key meesturen. Roteren maakt de vorige key direct ongeldig.',
        'current' => 'Huidige API-key',
        'ends_in' => 'Eindigt op :digits',
        'none' => 'Er is nog geen API-key aangemaakt.',
        'last_rotated' => 'Laatst geroteerd',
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
        'api_key' => 'API-key',
        'ip_address' => 'IP-adres',
        'user_agent' => 'User-agent',
    ],

    'actions' => [
        'rotate' => 'API-key roteren',
        'rotate_confirmation' => 'De huidige key werkt direct niet meer.',
        'save' => 'Instellingen opslaan',
        'copied' => 'Gekopieerd',
    ],

    'notifications' => [
        'saved' => 'Instellingen van de Content Catalog API opgeslagen',
        'rotated' => 'API-key geroteerd',
        'rotated_body' => 'Kopieer de nieuwe key nu. Hij wordt niet nog een keer getoond.',
    ],

];
