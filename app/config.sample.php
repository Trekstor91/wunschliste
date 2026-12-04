<?php
// Wird normalerweise von install.php erzeugt (als app/config.php).
return [
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'wunschliste',
        'user'    => 'wunschliste',
        'pass'    => 'geheim',
    ],
    // true = schöne URLs über .htaccess (mod_rewrite). false = index.php/pfad
    'pretty_urls' => true,
    // Optional feste Basis-URL, z. B. https://wunsch.example.de (ohne / am Ende).
    // Leer lassen = automatisch erkennen.
    'base_url' => '',
    'debug' => false,
];
