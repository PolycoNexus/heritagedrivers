<?php
declare(strict_types=1);

// Lokaler PHP-Testserver: vorhandene Dateien (CSS, Bilder) direkt ausliefern.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    csrf_check();
}

$routes = [
    'GET /' => 'home',
    'POST /anfrage' => 'enquiry_submit',
    'GET /login' => 'login_form',
    'POST /login' => 'login_submit',
    'POST /logout' => 'logout_submit',
    'GET /passwort-vergessen' => 'forgot_form',
    'POST /passwort-vergessen' => 'forgot_submit',
    'GET /passwort-neu' => 'reset_form',
    'POST /passwort-neu' => 'reset_submit',
    'GET /impressum' => 'imprint',
    'GET /datenschutz' => 'privacy',
    'GET /mitglieder' => 'members_home',
    'POST /mitglieder/teilnahme' => 'members_toggle',
    'GET /mitglieder/datei' => 'members_file',
    'GET /mitglieder/profil' => 'profile_form',
    'POST /mitglieder/profil' => 'profile_submit',
    'GET /admin' => 'admin_home',
    'POST /admin/anfrage' => 'admin_enquiry',
    'POST /admin/mitglied' => 'admin_member',
    'GET /admin/event' => 'admin_event_form',
    'POST /admin/event' => 'admin_event_save',
];

$handler = $routes["{$method} {$path}"] ?? null;
if ($handler === null) {
    http_response_code(404);
    render('notfound', ['title' => 'Seite nicht gefunden']);
    exit;
}

require APP_ROOT . '/app/controllers.php';
$handler();
