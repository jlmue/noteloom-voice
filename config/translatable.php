<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Entry Languages
    |--------------------------------------------------------------------------
    |
    | Notes and tasks keep their title and text once per language, in
    | note_translations and task_translations. Claude writes every language
    | listed here, so keep it equal to the keys of
    | "translation.supported_locales". Without a fallback locale an entry
    | that lacks a language shows the first one it has.
    |
    */

    'locales' => ['en', 'de', 'ru'],

    'locale_separator' => '-',

    'locale' => null,

    'use_fallback' => true,

    'use_property_fallback' => true,

    'fallback_locale' => null,

    'translation_model_namespace' => null,

    'translation_suffix' => 'Translation',

    'locale_key' => 'locale',

    'to_array_always_loads_translations' => false,

    'translations_wrapper' => null,

];
