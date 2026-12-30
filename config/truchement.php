<?php

return [

    // Locale code => label, in the order fallback and the switchers follow.
    // Null falls back to app.locales, then app.available_locales, then app.locale.
    'locales' => null,

    // Null means app.fallback_locale.
    'default' => null,

    // Key that marks a translated value inside a structure column: {"_t": {"en": "..."}}.
    'marker' => '_t',

    // Reading a missing locale returns the default locale, then the next configured one.
    'fallback' => true,

    // MySQL/MariaDB collation for localised search and sort (case- and accent-insensitive).
    'collation' => 'utf8mb4_unicode_ci',

    // Fields with affixes get a cycling suffix action. False uses the label menu everywhere.
    'affix' => true,

];
