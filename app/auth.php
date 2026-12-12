<?php
declare(strict_types=1);

// Alle Berechtigungen werden hier auf dem Server geprüft, nie nur im Browser.

function current_member(): ?array
{
    static $m = false;
    if ($m === false) {
        $m = null;
        if (!empty($_SESSION['member_id'])) {
            $m = q('SELECT id, email, full_name, role, approved FROM members WHERE id = ?', [$_SESSION['member_id']])->fetch() ?: null;
            if (!$m || !$m['approved']) {
                $m = null;
                unset($_SESSION['member_id']);
            }
        }
    }
    return $m;
}

function is_admin(): bool
{
    $m = current_member();
    return $m !== null && $m['role'] === 'admin';
}

function require_member(): array
{
    $m = current_member();
    if (!$m) {
        redirect('/login');
    }
    return $m;
}

function require_admin(): array
{
    $m = require_member();
    if ($m['role'] !== 'admin') {
        http_response_code(403);
        exit('Keine Berechtigung.');
    }
    return $m;
}

function too_many_attempts(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $n = (int) q(
        'SELECT COUNT(*) FROM login_attempts WHERE attempted_at > ? AND (ip = ? OR email = ?)',
        [$since, client_ip(), $email]
    )->fetchColumn();
    return $n >= 8;
}

/** @return string|null Fehlermeldung, null bei Erfolg */
function attempt_login(string $email, string $password): ?string
{
    $email = mb_strtolower($email);
    if (too_many_attempts($email)) {
        return 'Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.';
    }
    $m = q('SELECT id, password_hash, approved FROM members WHERE email = ?', [$email])->fetch();
    // Supabase-Hashes ($2a$) prüft password_verify ebenfalls.
    if (!$m || !$m['password_hash'] || !password_verify($password, $m['password_hash'])) {
        q('INSERT INTO login_attempts (ip, email, attempted_at) VALUES (?, ?, NOW())', [client_ip(), $email]);
        return 'E-Mail oder Passwort ist falsch.';
    }
    if (!$m['approved']) {
        return 'Ihr Zugang ist noch nicht freigegeben.';
    }
    if (password_needs_rehash($m['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE members SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $m['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['member_id'] = $m['id'];
    q('UPDATE members SET last_login_at = NOW() WHERE id = ?', [$m['id']]);
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    return null;
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function create_password_reset(string $email): void
{
    $m = q('SELECT id, full_name, email FROM members WHERE email = ? AND approved = 1', [mb_strtolower($email)])->fetch();
    if (!$m) {
        return; // keine Auskunft, ob die Adresse existiert
    }
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO password_resets (token_hash, member_id, expires_at) VALUES (?, ?, ?)', [
        hash('sha256', $token), $m['id'], date('Y-m-d H:i:s', time() + 3600),
    ]);
    $link = rtrim((string) cfg('base_url'), '/') . '/passwort-neu?t=' . $token;
    send_mail(
        $m['email'],
        'Passwort neu setzen – The Heritage Drivers',
        "Guten Tag {$m['full_name']}\n\nÜber diesen Link können Sie ein neues Passwort setzen (gültig 1 Stunde):\n{$link}\n\nFalls Sie dies nicht angefordert haben, ignorieren Sie diese Nachricht.\n\nThe Heritage Drivers"
    );
}

function find_password_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return q(
        'SELECT token_hash, member_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
        [hash('sha256', $token)]
    )->fetch() ?: null;
}
