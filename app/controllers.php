<?php
declare(strict_types=1);

// ---------- Öffentlich ----------

function upcoming_events(int $limit = 4): array
{
    return q(
        "SELECT id, title, event_date, end_date, location, short_description, image_path
         FROM events
         WHERE approval_status = 'approved' AND archived = 0 AND COALESCE(end_date, event_date) >= CURDATE()
         ORDER BY event_date LIMIT {$limit}"
    )->fetchAll();
}

function home(): void
{
    render('home', ['title' => null, 'events' => upcoming_events(4)]);
}

function enquiry_submit(): void
{
    // Honeypot gegen Spam-Bots: das Feld ist für Menschen unsichtbar.
    if (post('website') !== '') {
        redirect('/#k4');
    }
    $name = post('full_name', 190);
    $email = mb_strtolower(post('email', 190));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Bitte geben Sie Ihren Namen und eine gültige E-Mail-Adresse an.', 'error');
        redirect('/#k4');
    }
    $recent = (int) q('SELECT COUNT(*) FROM enquiries WHERE ip = ? AND created_at > ?', [client_ip(), date('Y-m-d H:i:s', time() - 3600)])->fetchColumn();
    if ($recent >= 3) {
        flash('Ihre Anfrage ist bereits eingegangen. Wir melden uns.', 'ok');
        redirect('/#k4');
    }
    q('INSERT INTO enquiries (full_name, email, vehicle, message, language, ip) VALUES (?, ?, ?, ?, ?, ?)', [
        $name, $email, post('vehicle', 255), post('message', 3000), 'de', client_ip(),
    ]);
    $notify = (string) cfg('mail.notify', '');
    if ($notify !== '') {
        send_mail($notify, 'Neue Aufnahmeanfrage: ' . $name,
            "Neue Aufnahmeanfrage über heritagedrivers.ch\n\nName: {$name}\nE-Mail: {$email}\nFahrzeug: " . post('vehicle', 255) .
            "\n\n" . post('message', 3000) . "\n\nBearbeiten: " . rtrim((string) cfg('base_url'), '/') . '/admin');
    }
    flash('Vielen Dank. Ihre Anfrage ist eingegangen – der Vorstand meldet sich persönlich.', 'ok');
    redirect('/#k4');
}

function imprint(): void
{
    render('imprint', ['title' => 'Impressum']);
}

function privacy(): void
{
    render('privacy', ['title' => 'Datenschutz']);
}

// ---------- Login ----------

function login_form(): void
{
    if (current_member()) {
        redirect('/mitglieder');
    }
    render('login', ['title' => 'Mitglieder-Login']);
}

function login_submit(): void
{
    $err = attempt_login(post('email', 190), (string) ($_POST['password'] ?? ''));
    if ($err) {
        flash($err, 'error');
        redirect('/login');
    }
    redirect('/mitglieder');
}

function logout_submit(): void
{
    logout();
    flash('Sie wurden abgemeldet.');
    redirect('/');
}

function forgot_form(): void
{
    render('forgot', ['title' => 'Passwort vergessen']);
}

function forgot_submit(): void
{
    $email = post('email', 190);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && !too_many_attempts(mb_strtolower($email))) {
        q('INSERT INTO login_attempts (ip, email, attempted_at) VALUES (?, ?, NOW())', [client_ip(), mb_strtolower($email)]);
        create_password_reset($email);
    }
    flash('Falls die Adresse registriert ist, haben wir einen Link zum Zurücksetzen gesendet.');
    redirect('/login');
}

function reset_form(): void
{
    $t = (string) ($_GET['t'] ?? '');
    if (!find_password_reset($t)) {
        flash('Der Link ist ungültig oder abgelaufen.', 'error');
        redirect('/passwort-vergessen');
    }
    render('reset', ['title' => 'Neues Passwort', 'token' => $t]);
}

function reset_submit(): void
{
    $t = post('token', 64);
    $r = find_password_reset($t);
    if (!$r) {
        flash('Der Link ist ungültig oder abgelaufen.', 'error');
        redirect('/passwort-vergessen');
    }
    $pw = (string) ($_POST['password'] ?? '');
    if (mb_strlen($pw) < 10 || $pw !== (string) ($_POST['password2'] ?? '')) {
        flash('Das Passwort braucht mindestens 10 Zeichen, und beide Eingaben müssen übereinstimmen.', 'error');
        redirect('/passwort-neu?t=' . urlencode($t));
    }
    q('UPDATE members SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $r['member_id']]);
    q('UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?', [$r['token_hash']]);
    flash('Ihr Passwort ist gesetzt. Sie können sich jetzt anmelden.');
    redirect('/login');
}

// ---------- Mitglieder ----------

function members_home(): void
{
    $m = require_member();
    $events = q(
        "SELECT e.*,
            (SELECT COUNT(*) FROM event_participants p WHERE p.event_id = e.id) AS participants,
            EXISTS(SELECT 1 FROM event_participants p WHERE p.event_id = e.id AND p.member_id = ?) AS joined
         FROM events e
         WHERE e.approval_status = 'approved' AND e.archived = 0 AND COALESCE(e.end_date, e.event_date) >= CURDATE()
         ORDER BY e.event_date",
        [$m['id']]
    )->fetchAll();
    $files = [];
    if ($events) {
        $ids = array_column($events, 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (q("SELECT id, event_id, file_name FROM event_files WHERE event_id IN ({$in}) ORDER BY id", $ids) as $f) {
            $files[$f['event_id']][] = $f;
        }
    }
    render('members', ['title' => 'Mitgliederbereich', 'member' => $m, 'events' => $events, 'files' => $files]);
}

function members_toggle(): void
{
    $m = require_member();
    $id = post('event_id', 36);
    $e = q("SELECT id, max_participants FROM events WHERE id = ? AND approval_status = 'approved' AND archived = 0", [$id])->fetch();
    if (!$e) {
        redirect('/mitglieder');
    }
    $joined = q('SELECT 1 FROM event_participants WHERE event_id = ? AND member_id = ?', [$id, $m['id']])->fetchColumn();
    if ($joined) {
        q('DELETE FROM event_participants WHERE event_id = ? AND member_id = ?', [$id, $m['id']]);
        flash('Sie sind von der Ausfahrt abgemeldet.');
    } else {
        $count = (int) q('SELECT COUNT(*) FROM event_participants WHERE event_id = ?', [$id])->fetchColumn();
        if ($e['max_participants'] && $count >= (int) $e['max_participants']) {
            flash('Diese Ausfahrt ist ausgebucht.', 'error');
        } else {
            q('INSERT INTO event_participants (event_id, member_id) VALUES (?, ?)', [$id, $m['id']]);
            flash('Sie sind angemeldet.');
        }
    }
    redirect('/mitglieder#e-' . $id);
}

function members_file(): void
{
    require_member();
    $f = q('SELECT file_name, stored_name FROM event_files WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
    $path = $f ? APP_ROOT . '/storage/event-files/' . basename($f['stored_name']) : '';
    if (!$f || !is_file($path)) {
        http_response_code(404);
        exit('Datei nicht gefunden.');
    }
    header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $f['file_name']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
}

function profile_form(): void
{
    $m = require_member();
    render('profile', ['title' => 'Mein Profil', 'member' => $m]);
}

function profile_submit(): void
{
    $m = require_member();
    $name = post('full_name', 190);
    if ($name !== '') {
        q('UPDATE members SET full_name = ? WHERE id = ?', [$name, $m['id']]);
    }
    $pw = (string) ($_POST['password'] ?? '');
    if ($pw !== '') {
        $cur = (string) q('SELECT password_hash FROM members WHERE id = ?', [$m['id']])->fetchColumn();
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $cur)) {
            flash('Das aktuelle Passwort ist falsch.', 'error');
            redirect('/mitglieder/profil');
        }
        if (mb_strlen($pw) < 10 || $pw !== (string) ($_POST['password2'] ?? '')) {
            flash('Das neue Passwort braucht mindestens 10 Zeichen, und beide Eingaben müssen übereinstimmen.', 'error');
            redirect('/mitglieder/profil');
        }
        q('UPDATE members SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $m['id']]);
    }
    flash('Profil gespeichert.');
    redirect('/mitglieder/profil');
}

// ---------- Admin ----------

function admin_home(): void
{
    require_admin();
    render('admin', [
        'title' => 'Verwaltung',
        'enquiries' => q("SELECT * FROM enquiries ORDER BY status = 'new' DESC, created_at DESC LIMIT 100")->fetchAll(),
        'members' => q('SELECT id, email, full_name, role, approved, last_login_at FROM members ORDER BY approved, full_name')->fetchAll(),
        'events' => q('SELECT e.*, (SELECT COUNT(*) FROM event_participants p WHERE p.event_id = e.id) AS participants FROM events e ORDER BY archived, event_date DESC')->fetchAll(),
    ]);
}

function admin_enquiry(): void
{
    $admin = require_admin();
    $id = (int) post('id', 12);
    $action = post('action', 20);
    $enq = q('SELECT * FROM enquiries WHERE id = ?', [$id])->fetch();
    if (!$enq) {
        redirect('/admin');
    }
    if ($action === 'accept') {
        // Mitglied anlegen (freigegeben, ohne Passwort) und Einladungslink zum Passwortsetzen senden.
        $exists = q('SELECT id FROM members WHERE email = ?', [$enq['email']])->fetchColumn();
        if (!$exists) {
            q('INSERT INTO members (id, email, full_name, role, approved) VALUES (?, ?, ?, ?, 1)', [uuid(), $enq['email'], $enq['full_name'], 'member']);
        } else {
            q('UPDATE members SET approved = 1 WHERE id = ?', [$exists]);
        }
        create_password_reset($enq['email']);
        q("UPDATE enquiries SET status = 'accepted', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?", [$admin['id'], $id]);
        flash('Aufgenommen. Die Einladung zum Passwortsetzen ist verschickt.');
    } elseif (in_array($action, ['reviewed', 'declined'], true)) {
        q('UPDATE enquiries SET status = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?', [$action, $admin['id'], $id]);
        flash('Anfrage aktualisiert.');
    }
    redirect('/admin#anfragen');
}

function admin_member(): void
{
    $admin = require_admin();
    $id = post('id', 36);
    $action = post('action', 20);
    if ($id === $admin['id'] && in_array($action, ['revoke', 'make_member'], true)) {
        flash('Den eigenen Admin-Zugang können Sie hier nicht entfernen.', 'error');
        redirect('/admin#mitglieder');
    }
    $map = [
        'approve' => 'UPDATE members SET approved = 1 WHERE id = ?',
        'revoke' => 'UPDATE members SET approved = 0 WHERE id = ?',
        'make_admin' => "UPDATE members SET role = 'admin' WHERE id = ?",
        'make_member' => "UPDATE members SET role = 'member' WHERE id = ?",
    ];
    if (isset($map[$action])) {
        q($map[$action], [$id]);
        flash('Mitglied aktualisiert.');
    }
    if ($action === 'invite') {
        $email = q('SELECT email FROM members WHERE id = ?', [$id])->fetchColumn();
        if ($email) {
            create_password_reset((string) $email);
            flash('Link zum Passwortsetzen verschickt.');
        }
    }
    redirect('/admin#mitglieder');
}

function admin_event_form(): void
{
    require_admin();
    $e = null;
    if (!empty($_GET['id'])) {
        $e = q('SELECT * FROM events WHERE id = ?', [(string) $_GET['id']])->fetch() ?: null;
    }
    render('admin_event', ['title' => $e ? 'Ausfahrt bearbeiten' : 'Neue Ausfahrt', 'event' => $e]);
}

function admin_event_save(): void
{
    $admin = require_admin();
    $id = post('id', 36);
    $date = post('event_date', 10);
    $end = post('end_date', 10) ?: null;
    $title = post('title', 190);
    if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ($end && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end))) {
        flash('Titel und Datum sind Pflicht.', 'error');
        redirect('/admin/event' . ($id ? '?id=' . urlencode($id) : ''));
    }
    $max = post('max_participants', 6);
    $data = [
        $title, $date, $end, post('location', 255), post('short_description', 500), post('long_description', 10000),
        $max === '' ? null : max(1, (int) $max), isset($_POST['archived']) ? 1 : 0,
    ];
    if ($id && q('SELECT 1 FROM events WHERE id = ?', [$id])->fetchColumn()) {
        q('UPDATE events SET title=?, event_date=?, end_date=?, location=?, short_description=?, long_description=?, max_participants=?, archived=? WHERE id=?', [...$data, $id]);
    } else {
        $id = uuid();
        q('INSERT INTO events (title, event_date, end_date, location, short_description, long_description, max_participants, archived, id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)', [...$data, $id, $admin['id']]);
    }

    // Bild (öffentlich) und Roadbook (nur Mitglieder) – Typ wird am Inhalt geprüft, Namen werden neu vergeben.
    if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $info = @getimagesize($_FILES['image']['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
        if ($ext && $_FILES['image']['size'] <= 8 * 1024 * 1024) {
            $name = bin2hex(random_bytes(12)) . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], APP_ROOT . '/public/uploads/events/' . $name);
            q('UPDATE events SET image_path = ? WHERE id = ?', ['/uploads/events/' . $name, $id]);
        } else {
            flash('Bild nicht übernommen: nur JPG, PNG oder WebP bis 8 MB.', 'error');
        }
    }
    if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
        $orig = preg_replace('/[^\w.\- ]+/u', '_', basename((string) $_FILES['file']['name'])) ?: 'datei';
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf', 'gpx', 'jpg', 'jpeg', 'png'], true) && $_FILES['file']['size'] <= 20 * 1024 * 1024) {
            $stored = bin2hex(random_bytes(12)) . '.' . $ext;
            move_uploaded_file($_FILES['file']['tmp_name'], APP_ROOT . '/storage/event-files/' . $stored);
            q('INSERT INTO event_files (event_id, file_name, stored_name, uploaded_by) VALUES (?, ?, ?, ?)', [$id, $orig, $stored, $admin['id']]);
        } else {
            flash('Datei nicht übernommen: nur PDF, GPX, JPG oder PNG bis 20 MB.', 'error');
        }
    }
    if (!isset($_SESSION['flash'])) {
        flash('Ausfahrt gespeichert.');
    }
    redirect('/admin#ausfahrten');
}
