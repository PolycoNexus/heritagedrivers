<?php
// Vorlage. Kopieren nach config/config.php und Werte eintragen.
// config/config.php ist in .gitignore und gehört NIE ins Repository.
return [
    'debug' => false,
    'https' => true,                       // false nur für lokale Tests ohne HTTPS
    'base_url' => 'https://heritagedrivers.ch',

    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=DATENBANKNAME;charset=utf8mb4',
        'user' => 'DATENBANKBENUTZER',
        'password' => 'PASSWORT',
    ],

    'mail' => [
        'from' => 'The Heritage Drivers <info@heritagedrivers.ch>',
        'notify' => 'info@heritagedrivers.ch', // erhält neue Aufnahmeanfragen
    ],

    // Platzhalter im Footer, bis die Vereinsdaten feststehen
    'club' => [
        'seat' => '[VEREINSSITZ]',
        'email' => 'info@heritagedrivers.ch',
    ],
];
