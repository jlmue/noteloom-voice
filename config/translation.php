<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    |
    | The languages of the application and the name each one shows in the
    | language menu. Every page carries its locale as the first part of its
    | address, for example /en/notes, /de/notes and /ru/notes. The texts live in lang/.
    |
    */

    'supported_locales' => [
        'en' => 'English',
        'de' => 'Deutsch',
        'ru' => 'Русский',
    ],

    /*
    |--------------------------------------------------------------------------
    | Locale Cookie
    |--------------------------------------------------------------------------
    |
    | The browser writes this cookie when the user picks a language. It decides
    | the language of an address that names none, such as the bare domain.
    |
    */

    'cookie_name' => 'locale',

];
