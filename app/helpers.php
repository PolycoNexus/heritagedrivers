<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cfg(string $path, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $default;
        }
        $v = $v[$k];
    }
    return $v;
}

function render(string $view, array $vars = [], string $layout = 'layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . "/app/views/{$view}.php";
    $content = ob_get_clean();
    require APP_ROOT . "/app/views/{$layout}.php";
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Ungültige Anfrage. Bitte Seite neu laden.');
    }
}

function post(string $key, int $max = 2000): string
{
    $v = $_POST[$key] ?? '';
    $v = is_string($v) ? trim($v) : '';
    return mb_substr($v, 0, $max);
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

const MONTHS_DE = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

function date_de(?string $date, ?string $end = null): string
{
    if (!$date) {
        return '';
    }
    $d = new DateTimeImmutable($date);
    if ($end && $end !== $date) {
        $x = new DateTimeImmutable($end);
        if ($x->format('Y-m') === $d->format('Y-m')) {
            return $d->format('j.') . '–' . $x->format('j.') . ' ' . MONTHS_DE[(int) $x->format('n')];
        }
        return $d->format('j.') . ' ' . MONTHS_DE[(int) $d->format('n')] . ' – ' . $x->format('j.') . ' ' . MONTHS_DE[(int) $x->format('n')];
    }
    return $d->format('j.') . ' ' . MONTHS_DE[(int) $d->format('n')];
}
