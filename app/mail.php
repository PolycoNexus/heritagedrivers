<?php
declare(strict_types=1);

// Versand über die PHP-Mailfunktion von cyon. Nur an feste oder geprüfte Empfänger,
// nie an Adressen, die ein Besucher frei angeben kann (kein offenes Relay).

function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $from = (string) cfg('mail.from', 'The Heritage Drivers <info@heritagedrivers.ch>');
    $headers = [
        'From: ' . $from,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $subject = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], '', $subject)) . '?=';
    if (!empty($GLOBALS['config']['debug']) && !empty($GLOBALS['config']['mail']['log_only'])) {
        error_log("MAIL an {$to}: {$subject}\n{$body}");
        return true;
    }
    return mail($to, $subject, $body, implode("\r\n", $headers));
}
