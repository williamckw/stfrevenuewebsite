<?php
declare(strict_types=1);

const STF_PRIVATE = __DIR__;
const STF_PUBLIC = __DIR__ . '/../public';
const STF_BASE = 'https://stfrevenue.com.my/';
require_once __DIR__ . '/mailer.php';

function stf_h(?string $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function stf_db(): PDO {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . STF_PRIVATE . '/content.sqlite');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout=5000');
        $db->exec('PRAGMA secure_delete=ON');
    }
    return $db;
}

function stf_user_schema(): void {
    static $ready = false;
    if ($ready) { return; }
    $db = stf_db();
    $columns = array_column($db->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!$columns) { throw new RuntimeException('Post Admin users are not initialized. Run setup.php.'); }
    $legacy = !in_array('role', $columns, true);
    foreach ([
        'role' => "TEXT NOT NULL DEFAULT 'editor'",
        'approved' => 'INTEGER NOT NULL DEFAULT 1',
        'must_change_password' => 'INTEGER NOT NULL DEFAULT 0',
        'session_version' => 'INTEGER NOT NULL DEFAULT 1',
        'created_at' => "TEXT NOT NULL DEFAULT ''",
        'created_by' => "TEXT NOT NULL DEFAULT ''",
        'last_login_at' => "TEXT NOT NULL DEFAULT ''",
        'email' => "TEXT NOT NULL DEFAULT ''",
        'email_cipher' => "TEXT NOT NULL DEFAULT ''",
        'email_lookup' => "TEXT NOT NULL DEFAULT ''",
    ] as $name => $definition) {
        if (!in_array($name, $columns, true)) { $db->exec('ALTER TABLE users ADD COLUMN ' . $name . ' ' . $definition); }
    }
    if ($legacy) { $db->exec("UPDATE users SET role = 'admin' WHERE username = 'postadmin'"); }
    $db->exec('CREATE TABLE IF NOT EXISTS user_activity (id INTEGER PRIMARY KEY AUTOINCREMENT, actor TEXT NOT NULL, action TEXT NOT NULL, target TEXT NOT NULL, occurred_at TEXT NOT NULL)');
    $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique ON users(lower(email)) WHERE email <> ''");
    $staff = $db->query('SELECT username,email,email_cipher,email_lookup FROM users')->fetchAll();
    $migratedEmail = false;
    foreach ($staff as $member) {
        if ($member['email'] !== '') {
            $email = strtolower($member['email']);
            $db->prepare('UPDATE users SET email = ?, email_cipher = ?, email_lookup = ? WHERE username = ?')
                ->execute(['', stf_encrypt(['email' => $email]), stf_email_lookup($email), $member['username']]);
            $migratedEmail = true;
        } elseif ($member['email_cipher'] !== '' && $member['email_lookup'] === '') {
            $db->prepare('UPDATE users SET email_lookup = ? WHERE username = ?')
                ->execute([stf_email_lookup(stf_user_email($member['email_cipher'])), $member['username']]);
        }
    }
    $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS users_email_lookup_unique ON users(email_lookup) WHERE email_lookup <> ''");
    if ($migratedEmail) { $db->exec('VACUUM'); }
    $db->exec('CREATE TABLE IF NOT EXISTS entry_revisions (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT NOT NULL, slug TEXT NOT NULL, payload TEXT NOT NULL, saved_at TEXT NOT NULL, saved_by TEXT NOT NULL)');
    $db->exec('CREATE INDEX IF NOT EXISTS entry_revisions_lookup ON entry_revisions(kind, slug, id DESC)');
    $db->exec('CREATE TABLE IF NOT EXISTS admin_alerts (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT NOT NULL, actor TEXT NOT NULL, subject TEXT NOT NULL, detail TEXT NOT NULL, reviewed_at TEXT NOT NULL DEFAULT \'\', reviewed_by TEXT NOT NULL DEFAULT \'\')');
    $attemptColumns = array_column($db->query('PRAGMA table_info(login_attempts)')->fetchAll(), 'name');
    if ($attemptColumns && !in_array('username', $attemptColumns, true)) {
        $db->exec("ALTER TABLE login_attempts ADD COLUMN username TEXT NOT NULL DEFAULT ''");
    }
    if ($attemptColumns) {
        $db->exec('CREATE INDEX IF NOT EXISTS login_attempts_ip_time ON login_attempts(ip, attempted_at)');
        $db->exec('CREATE INDEX IF NOT EXISTS login_attempts_user_time ON login_attempts(username, attempted_at)');
    }
    $ready = true;
}

function stf_user_audit(string $action, string $target): void {
    stf_db()->prepare('INSERT INTO user_activity(actor,action,target,occurred_at) VALUES(?,?,?,?)')
        ->execute([(string)($_SESSION['user'] ?? 'setup'), $action, $target, gmdate('c')]);
}

function stf_admin_alert(string $subject, string $detail): void {
    try {
        stf_db()->prepare('INSERT INTO admin_alerts(created_at,actor,subject,detail) VALUES(?,?,?,?)')
            ->execute([gmdate('c'), (string)($_SESSION['user'] ?? 'system'), $subject, $detail]);
        $recipients = stf_db()->query("SELECT email_cipher FROM users WHERE role = 'admin' AND approved = 1 AND email_cipher <> ''")->fetchAll(PDO::FETCH_COLUMN);
        foreach (array_unique($recipients) as $recipient) {
            try {
                $email = stf_user_email($recipient);
                stf_mail_send($email, 'STF Revenue Post Admin needs review',
                    "A Post Admin operation needs administrator review.\n\n$subject\n\nSign in to Post Admin to inspect the alert and any saved versions. No content was restored automatically.\n\nSTF Revenue");
            } catch (Throwable $mailError) { error_log('STF admin alert email failed: ' . $mailError->getMessage()); }
        }
    } catch (Throwable $alertError) { error_log('STF admin alert could not be recorded: ' . $alertError->getMessage()); }
}

function stf_password_hash(string $password): string {
    if (!defined('PASSWORD_ARGON2ID')) { throw new RuntimeException('PHP Argon2id support is required.'); }
    return password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]);
}

function stf_require_admin(): void {
    if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('Administrator access required.'); }
}

function stf_admin_login_url(): string {
    $configured = trim((string)getenv('STF_ADMIN_LOGIN_URL'));
    if ($configured !== '' && preg_match('#^https://[a-z0-9.-]+(?::\d+)?/post-admin/?$#i', $configured)) {
        return rtrim($configured, '/') . '/';
    }
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if (preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/', $host)) { return 'http://' . $host . '/post-admin/'; }
    throw new RuntimeException('Set STF_ADMIN_LOGIN_URL to the HTTPS Post Admin address.');
}

function stf_notify_staff(string $username, string $email, string $kind): string {
    if ($email === '') { return 'No email address is set, so no notification was sent.'; }
    try {
        $url = stf_admin_login_url();
        $subject = $kind === 'approval' ? 'STF Revenue Post Admin access approved' : 'STF Revenue Post Admin password reset';
        $intro = $kind === 'approval' ? 'Your Post Admin account has been approved.' : 'An administrator reset your Post Admin password.';
        $body = "Hello $username,\n\n$intro\n\nUsername: $username\nPost Admin: $url\n\nAsk your STF administrator for the temporary password through a private channel. You will be asked to set your own password at first sign-in.\n\nSTF Revenue Post Admin";
        $delivery = stf_mail_send($email, $subject, $body);
        stf_user_audit($kind . ' email ' . $delivery, $username);
        return $delivery === 'sent' ? 'Notification emailed.' : 'Email preview saved locally; SMTP delivery is not configured yet.';
    } catch (Throwable $error) {
        stf_user_audit($kind . ' email failed', $username);
        return 'Notification was not sent: ' . $error->getMessage();
    }
}

function stf_key(): string {
    $key = file_get_contents(STF_PRIVATE . '/key.bin');
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('Private encryption key is missing. Run setup.php.');
    }
    return $key;
}

function stf_email_lookup(string $email): string {
    return $email === '' ? '' : hash_hmac('sha256', strtolower($email), stf_key());
}

function stf_email_cipher(string $email): string {
    return $email === '' ? '' : stf_encrypt(['email' => strtolower($email)]);
}

function stf_user_email(string $cipher): string {
    return $cipher === '' ? '' : (string)(stf_decrypt($cipher)['email'] ?? '');
}

function stf_encrypt(array $data): string {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    return base64_encode($nonce . sodium_crypto_secretbox($json, $nonce, stf_key()));
}

function stf_decrypt(string $value): array {
    $raw = base64_decode($value, true);
    if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        throw new RuntimeException('Invalid encrypted entry.');
    }
    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, stf_key());
    if ($plain === false) {
        throw new RuntimeException('Unable to decrypt entry.');
    }
    return json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
}

function stf_encrypt_bytes(string $plain): string {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return $nonce . sodium_crypto_secretbox($plain, $nonce, stf_key());
}

function stf_decrypt_bytes(string $raw): string {
    if (strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) { throw new RuntimeException('Invalid encrypted image.'); }
    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, stf_key());
    if ($plain === false) { throw new RuntimeException('Unable to decrypt image.'); }
    return $plain;
}

function stf_private_image_name(string $path): string {
    $name = basename($path);
    return preg_match('/^editor-[a-f0-9]{24}\.webp$/', $name) ? $name : '';
}

function stf_admin_image_url(string $path): string {
    $name = stf_private_image_name($path);
    return $name ? '/post-admin/?action=image&name=' . rawurlencode($name) : '/' . stf_image($path);
}

function stf_entries(?string $kind = null, bool $publishedOnly = false): array {
    $sql = 'SELECT kind, slug, payload FROM entries WHERE 1=1';
    $params = [];
    if ($kind !== null) { $sql .= ' AND kind = ?'; $params[] = $kind; }
    if ($publishedOnly) { $sql .= ' AND draft = 0'; }
    $items = [];
    $stmt = stf_db()->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt as $row) {
        $item = stf_decrypt($row['payload']);
        $item['kind'] = $row['kind'];
        $item['slug'] = $row['slug'];
        $items[] = $item;
    }
    usort($items, fn($a, $b) => strcmp($b['published_at'] ?? '', $a['published_at'] ?? ''));
    return $items;
}

function stf_entry(string $kind, string $slug): ?array {
    $stmt = stf_db()->prepare('SELECT payload FROM entries WHERE kind = ? AND slug = ?');
    $stmt->execute([$kind, $slug]);
    $row = $stmt->fetch();
    return $row ? stf_decrypt($row['payload']) + ['kind' => $kind, 'slug' => $slug] : null;
}

function stf_save(string $kind, string $slug, array $data): void {
    $stmt = stf_db()->prepare('INSERT INTO entries(kind, slug, draft, payload, updated_at) VALUES(?,?,?,?,?)
        ON CONFLICT(kind,slug) DO UPDATE SET draft=excluded.draft,payload=excluded.payload,updated_at=excluded.updated_at');
    $stmt->execute([$kind, $slug, !empty($data['draft']) ? 1 : 0, stf_encrypt($data), gmdate('c')]);
}

function stf_save_with_revision(string $kind, string $slug, array $data, ?array $previous): void {
    $db = stf_db();
    $db->beginTransaction();
    try {
        if ($previous !== null) {
            $db->prepare('INSERT INTO entry_revisions(kind,slug,payload,saved_at,saved_by) VALUES(?,?,?,?,?)')
                ->execute([$kind, $slug, stf_encrypt($previous), (string)($previous['updated_at'] ?? gmdate('c')), (string)($previous['updated_by'] ?? $previous['created_by'] ?? 'Imported')]);
        }
        stf_save($kind, $slug, $data);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $error;
    }
}

function stf_revision(int $id): ?array {
    $stmt = stf_db()->prepare('SELECT id,kind,slug,payload,saved_at,saved_by FROM entry_revisions WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function stf_restore_revision(int $id): string {
    stf_require_admin();
    $revision = stf_revision($id);
    if (!$revision) { throw new InvalidArgumentException('Saved version not found.'); }
    $kind = $revision['kind']; $slug = $revision['slug'];
    $current = stf_entry($kind, $slug);
    if (!$current) { throw new InvalidArgumentException('The current post could not be found.'); }
    $restored = stf_decrypt($revision['payload']);
    $actor = (string)$_SESSION['user']; $now = gmdate('c');
    $restored['updated_by'] = $actor;
    $restored['updated_at'] = $now;
    $history = $current['history'] ?? [];
    $history[] = ['at' => $now, 'by' => $actor, 'action' => 'Restored saved version #' . $id];
    $restored['history'] = array_slice($history, -30);
    stf_save_with_revision($kind, $slug, $restored, $current);
    try { stf_publish(); }
    catch (Throwable $error) {
        stf_admin_alert('Publishing failed after restoring ' . $kind . '/' . $slug, $error->getMessage());
        throw new RuntimeException('The version was restored in Post Admin, but publishing failed. Review the administrator alert.');
    }
    stf_user_audit('Restored post version #' . $id, $kind . '/' . $slug);
    return 'Saved version restored and published.';
}

function stf_slug(string $title): string {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $ascii ?: ''), '-'));
    return $slug !== '' ? substr($slug, 0, 90) : 'post-' . bin2hex(random_bytes(4));
}

function stf_date(?string $value): string {
    if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) { return ''; }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date->format('j F Y') : '';
}

function stf_url(?string $value): string {
    $value = trim((string)$value);
    $parts = parse_url($value);
    return is_array($parts) && in_array($parts['scheme'] ?? '', ['https', 'http'], true) && !empty($parts['host']) ? $value : '';
}

function stf_link_attrs(string $url): string {
    $host = strtolower((string)(parse_url(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), PHP_URL_HOST) ?: ''));
    $siteHost = strtolower((string)(parse_url(STF_BASE, PHP_URL_HOST) ?: ''));
    return $host !== '' && $host !== $siteHost ? ' target="_blank" rel="noopener noreferrer"' : '';
}

function stf_categories(array $item): array {
    $categories = $item['categories'] ?? null;
    if (!is_array($categories)) { $categories = [trim((string)($item['category'] ?? ''))]; }
    return array_values(array_filter(array_map('strval', $categories), fn($x) => trim($x) !== ''));
}

function stf_category_label(array $item): string {
    $categories = stf_categories($item);
    return $categories ? implode(' · ', array_slice($categories, 0, 3)) : 'NEWS';
}

function stf_button_icon(string $name): string {
    $paths = [
        'whatsapp' => '<path d="M20.5 11.8a8.5 8.5 0 0 1-12.4 7.5L3 20.7l1.4-5A8.5 8.5 0 1 1 20.5 11.8Z"/><path d="M8.4 8.2c.2-.4.4-.5.7-.5h.5l.7 1.8-.5.8c.5 1 1.3 1.8 2.3 2.3l.8-.5 1.8.7v.6c0 .3-.1.5-.5.7-1 .5-2.8-.1-4.3-1.6-1.5-1.5-2.1-3.3-1.5-4.3Z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7" fill="currentColor" stroke="none"/>',
        'facebook' => '<path d="M14.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5H18V3.9c-.4-.1-1.6-.2-2.8-.2-2.8 0-4.7 1.7-4.7 4.8V10H8v3h2.5v8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h3"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7 .2l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1M14 11a5 5 0 0 0-7-.2l-2 2a5 5 0 0 0 7.1 7.1l1.1-1.1"/>',
        'email' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    ];
    return isset($paths[$name]) ? '<svg class="post-button-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>' : '';
}

function stf_button_expiry(?string $value): ?DateTimeImmutable {
    if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value)) { return null; }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Asia/Kuala_Lumpur'));
    return $date && $date->format('Y-m-d\TH:i') === $value ? $date : null;
}

function stf_button_url(array $block, string $title): string {
    $url = stf_url($block['url'] ?? '');
    if (!$url || ($block['icon'] ?? '') !== 'whatsapp') { return $url; }
    $parts = parse_url($url);
    if (!in_array(strtolower($parts['host'] ?? ''), ['wa.me', 'api.whatsapp.com'], true)) { return $url; }
    parse_str($parts['query'] ?? '', $query);
    $query['text'] = trim((string)($block['message'] ?? '')) ?: $title;
    return $parts['scheme'] . '://' . $parts['host'] . ($parts['path'] ?? '') . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function stf_image(?string $value, int $depth = 0): string {
    $value = trim((string)$value);
    if (str_starts_with($value, '/stfrevenuewebsite/')) { $value = substr($value, strlen('/stfrevenuewebsite/')); }
    elseif (str_starts_with($value, '/')) { $value = substr($value, 1); }
    if (!str_starts_with($value, 'assets/') || str_contains($value, '..') || str_contains($value, '?') || str_contains($value, '#')) {
        $value = 'assets/office.webp';
    }
    return str_repeat('../', $depth) . $value;
}

function stf_inline(string $text): string {
    $text = stf_h($text);
    $text = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
        fn($m) => '<a href="' . $m[2] . '"' . stf_link_attrs($m[2]) . '>' . $m[1] . '</a>', $text);
    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
    return preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $text);
}

function stf_markdown(string $body): string {
    $blocks = []; $paragraph = []; $list = [];
    $flushParagraph = function() use (&$blocks, &$paragraph): void {
        if ($paragraph) { $blocks[] = '<p>' . implode(' ', array_map('stf_inline', $paragraph)) . '</p>'; $paragraph = []; }
    };
    $flushList = function() use (&$blocks, &$list): void {
        if ($list) { $blocks[] = '<ul>' . implode('', array_map(fn($x) => '<li>' . stf_inline($x) . '</li>', $list)) . '</ul>'; $list = []; }
    };
    foreach (preg_split('/\r?\n/', $body) as $raw) {
        $line = trim($raw);
        if ($line === '') { $flushParagraph(); $flushList(); }
        elseif (str_starts_with($line, '- ') || str_starts_with($line, '* ')) { $flushParagraph(); $list[] = substr($line, 2); }
        elseif (preg_match('/^(#{2,3})\s+(.+)$/', $line, $m)) {
            $flushParagraph(); $flushList(); $level = strlen($m[1]);
            $blocks[] = "<h$level>" . stf_inline($m[2]) . "</h$level>";
        } else { $flushList(); $paragraph[] = $line; }
    }
    $flushParagraph(); $flushList();
    return implode("\n", $blocks);
}

function stf_image_button(string $path, string $alt): string {
    $src = stf_h(stf_image($path, 1));
    $label = stf_h($alt ?: 'Enlarge image');
    return '<button class="post-image-trigger" type="button" data-lightbox-src="' . $src . '" data-lightbox-alt="' . $label . '" aria-label="Enlarge image: ' . $label . '"><img src="' . $src . '" alt="' . $label . '" loading="lazy" decoding="async"></button>';
}

function stf_render_blocks(array $item): string {
    $blocks = $item['blocks'] ?? null;
    if (!is_array($blocks)) {
        $blocks = [['type' => 'text', 'text' => $item['body'] ?? '']];
        if (!empty($item['gallery'])) { $blocks[] = ['type' => 'gallery', 'images' => $item['gallery'], 'columns' => 2]; }
    }
    $html = '';
    foreach ($blocks as $block) {
        if (!is_array($block)) { continue; }
        $type = $block['type'] ?? '';
        if ($type === 'text' && trim((string)($block['text'] ?? '')) !== '') {
            $html .= '<div class="post-block post-block--text">' . stf_markdown((string)$block['text']) . '</div>';
        } elseif ($type === 'image' && !empty($block['path'])) {
            $size = in_array($block['size'] ?? '', ['small', 'medium', 'full'], true) ? $block['size'] : 'full';
            $align = in_array($block['align'] ?? '', ['left', 'center', 'right'], true) ? $block['align'] : 'center';
            $caption = !empty($block['caption']) ? '<figcaption>' . stf_h($block['caption']) . '</figcaption>' : '';
            $html .= '<figure class="post-block post-block--image post-block--' . $size . ' post-block--' . $align . '">' . stf_image_button($block['path'], $block['alt'] ?? '') . $caption . '</figure>';
        } elseif ($type === 'gallery') {
            $columns = (int)($block['columns'] ?? 2) === 3 ? 3 : 2;
            $figures = '';
            foreach (array_slice($block['images'] ?? [], 0, 20) as $photo) {
                if (empty($photo['path'])) { continue; }
                $caption = !empty($photo['caption']) ? '<figcaption>' . stf_h($photo['caption']) . '</figcaption>' : '';
                $figures .= '<figure>' . stf_image_button($photo['path'], $photo['alt'] ?? '') . $caption . '</figure>';
            }
            if ($figures !== '') { $html .= '<div class="post-block post-gallery post-gallery--' . $columns . '">' . $figures . '</div>'; }
        } elseif ($type === 'details') {
            $rows = '';
            foreach (array_slice($block['rows'] ?? [], 0, 12) as $row) {
                if (!empty($row['label']) && !empty($row['value'])) { $rows .= '<div><dt>' . stf_h($row['label']) . '</dt><dd>' . stf_h($row['value']) . '</dd></div>'; }
            }
            if ($rows !== '') { $html .= '<section class="post-block post-custom-details"><h2>' . stf_h($block['title'] ?? 'Details') . '</h2><dl>' . $rows . '</dl></section>'; }
        } elseif ($type === 'button') {
            $url = stf_button_url($block, (string)($item['title'] ?? ''));
            if ($url && !empty($block['label'])) {
                $style = ($block['style'] ?? '') === 'outline' ? 'outline' : 'solid';
                $icon = stf_button_icon((string)($block['icon'] ?? ''));
                $expiry = stf_button_expiry($block['expires_at'] ?? null);
                $content = $icon . '<span>' . stf_h($block['label']) . '</span>';
                if ($expiry && $expiry <= new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
                    $html .= '<div class="post-block post-button-block"><span class="btn ' . $style . ' post-button-expired" aria-disabled="true">' . $content . ' · Closed</span></div>';
                } else {
                    $expires = $expiry ? ' data-button-expires="' . stf_h($expiry->format(DATE_ATOM)) . '"' : '';
                    $html .= '<div class="post-block post-button-block"><a class="btn ' . $style . '" href="' . stf_h($url) . '"' . stf_link_attrs($url) . $expires . '>' . $content . '</a></div>';
                }
            }
        }
    }
    return $html;
}

function stf_card(array $item, int $depth = 0): string {
    $kind = $item['kind']; $url = str_repeat('../', $depth) . $kind . '/' . $item['slug'] . '.html';
    $label = $kind === 'events' ? 'EVENT' : stf_category_label($item);
    $action = $kind === 'events' ? 'View event' : 'Read story';
    $cover = $item['cover_card'] ?? $item['cover'] ?? '';
    $image = $cover ? '<img src="' . stf_h(stf_image($cover, $depth)) . '" alt="' . stf_h($item['cover_alt'] ?? '') . '" loading="lazy">' : '';
    return '<a class="archive-card cms-card' . ($cover ? '' : ' cms-card--no-image') . '" data-content-type="' . $kind . '" data-date="' . stf_h($item['published_at']) . '" href="' . stf_h($url) . '">' . $image . '<div><span>' . stf_h($label) . '</span><h3>' . stf_h($item['title']) . '</h3><p>' . stf_h($item['summary']) . '</p><small>' . stf_h(stf_date($item['published_at'])) . '</small><b>' . $action . ' ↗</b></div></a>';
}

function stf_write(string $path, string $contents): void {
    $temp = $path . '.tmp.' . bin2hex(random_bytes(6));
    if (file_put_contents($temp, $contents, LOCK_EX) === false || !rename($temp, $path)) {
        @unlink($temp);
        throw new RuntimeException('Could not write published page: ' . $path);
    }
}

function stf_publish_backup(string $path, string $directory, array &$before): void {
    if (array_key_exists($path, $before)) { return; }
    if (!is_file($path)) { $before[$path] = null; return; }
    $backup = $directory . '/' . hash('sha256', $path);
    if (!copy($path, $backup)) { throw new RuntimeException('Could not prepare a publication rollback copy.'); }
    chmod($backup, 0600);
    $before[$path] = $backup;
}

function stf_publish_write(string $path, string $contents, string $directory, array &$before): void {
    stf_publish_backup($path, $directory, $before);
    stf_write($path, $contents);
}

function stf_publish_delete(string $path, string $directory, array &$before): void {
    stf_publish_backup($path, $directory, $before);
    if (is_file($path) && !unlink($path)) { throw new RuntimeException('Could not remove an outdated published file.'); }
}

function stf_publish_rollback(array $before): bool {
    $complete = true;
    foreach (array_reverse($before, true) as $path => $backup) {
        try {
            if ($backup === null) {
                if (is_file($path) && !unlink($path)) { throw new RuntimeException('Could not remove newly published file.'); }
            }
            else {
                $contents = file_get_contents($backup);
                if ($contents === false) { throw new RuntimeException('Rollback copy is unreadable.'); }
                stf_write($path, $contents);
            }
        } catch (Throwable $error) {
            $complete = false;
            error_log('STF publication rollback failed for ' . $path . ': ' . $error->getMessage());
        }
    }
    return $complete;
}

function stf_metadata(array $item): string {
    $kind = $item['kind'];
    $title = $item['title'] . ' | STF Revenue';
    $url = STF_BASE . $kind . '/' . $item['slug'] . '.html';
    $image = !empty($item['cover']) ? STF_BASE . stf_image($item['cover']) : '';
    $isEvent = $kind === 'events' && !empty($item['start_date']);
    $organization = ['@type' => 'Organization', 'name' => 'STF Revenue (MM2H) Sdn Bhd', 'url' => STF_BASE];
    $schema = [
        '@context' => 'https://schema.org', '@type' => $isEvent ? 'Event' : 'Article',
        $isEvent ? 'name' : 'headline' => $item['title'],
        'description' => $item['summary'], 'url' => $url, 'mainEntityOfPage' => $url,
    ];
    if ($image !== '') { $schema['image'] = $image; }
    if ($isEvent) {
        $schema['startDate'] = $item['start_date'];
        $schema['organizer'] = $organization;
        if (!empty($item['end_date'])) { $schema['endDate'] = $item['end_date']; }
        if (!empty($item['venue']) || !empty($item['city'])) {
            $schema['location'] = ['@type' => 'Place', 'name' => $item['venue'] ?: $item['city'], 'address' => $item['city'] ?? ''];
        }
    } else {
        $schema['datePublished'] = $item['published_at'];
        $schema['dateModified'] = $item['updated_at'] ?? $item['published_at'];
        $schema['author'] = $organization;
        $schema['publisher'] = $organization;
    }
    $breadcrumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => STF_BASE],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'News & Events', 'item' => STF_BASE . 'updates.html'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $item['title'], 'item' => $url],
    ]];
    $socialImage = $image !== '' ? '<meta property="og:image" content="' . stf_h($image) . '"><meta property="og:image:alt" content="' . stf_h($item['cover_alt'] ?? $item['title']) . '"><meta name="twitter:image" content="' . stf_h($image) . '">' : '';
    return '<title>' . stf_h($title) . '</title><meta name="description" content="' . stf_h($item['summary']) . '">' .
        '<meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="' . stf_h($url) . '">' .
        '<link rel="icon" type="image/webp" href="assets/favicon-32.webp" sizes="32x32">' .
        '<meta property="og:type" content="article"><meta property="og:site_name" content="STF Revenue">' .
        '<meta property="og:title" content="' . stf_h($title) . '"><meta property="og:description" content="' . stf_h($item['summary']) . '">' .
        '<meta property="og:url" content="' . stf_h($url) . '">' . $socialImage .
        '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '"><meta name="twitter:title" content="' . stf_h($title) . '"><meta name="twitter:description" content="' . stf_h($item['summary']) . '"><script type="application/ld+json">' .
        json_encode([$schema, $breadcrumb], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) . '</script>';
}

function stf_detail(array $item, array $related = [], bool $preview = false): string {
    $kind = $item['kind'];
    $source = file_get_contents(STF_PRIVATE . '/templates/' . $kind . '.html');
    if ($source === false) { throw new RuntimeException('Detail template is missing.'); }
    $source = preg_replace_callback('/<!-- SEO_START -->.*?<!-- SEO_END -->/s',
        fn() => '<!-- SEO_START -->' . stf_metadata($item) . '<!-- SEO_END -->', $source, 1);
    $source = preg_replace_callback('/(href|src)="(?!https?:|mailto:|tel:|#|\/)([^"]+)"/',
        fn($m) => $m[1] . '="../' . $m[2] . '"', $source);
    $source = str_replace('data-page="' . $kind . '"', 'data-page="updates"', $source);
    $layout = in_array($item['cover_layout'] ?? '', ['poster', 'square', 'wide'], true) ? $item['cover_layout'] : 'wide';
    $detailRows = [];
    if ($kind === 'events') {
        if (!empty($item['start_date'])) {
            $dates = stf_date($item['start_date']);
            if (!empty($item['end_date']) && $item['end_date'] !== $item['start_date']) { $dates .= ' – ' . stf_date($item['end_date']); }
            $detailRows[] = ['Date', $dates];
        }
        foreach (['time' => 'Time', 'venue' => 'Venue', 'city' => 'Location'] as $field => $label) {
            if (!empty($item[$field])) { $detailRows[] = [$label, $item[$field]]; }
        }
    }
    $detailsHtml = implode('', array_map(fn($row) => '<div><dt>' . stf_h($row[0]) . '</dt><dd>' . stf_h($row[1]) . '</dd></div>', $detailRows));
    $eventInfo = $detailRows && (!array_key_exists('show_event_info', $item) || $item['show_event_info']) ? '<div class="post-event-info"><p class="post-kicker">EVENT DETAILS</p><dl>' . $detailsHtml . '</dl></div>' : '';
    $category = $kind === 'events' ? 'EVENTS' : mb_strtoupper(stf_category_label($item));
    $actions = '';
    if ($url = stf_url($item['registration_url'] ?? '')) { $actions .= '<a class="btn solid" href="' . stf_h($url) . '"' . stf_link_attrs($url) . '>Event registration ↗</a>'; }
    if ($url = stf_url($item['source_url'] ?? '')) { $actions .= '<a class="post-source" href="' . stf_h($url) . '"' . stf_link_attrs($url) . '>View original announcement ↗</a>'; }
    $actionsHtml = $actions ? '<div class="post-actions">' . $actions . '</div>' : '';
    $coverImage = stf_image_button($item['cover'] ?? '', $item['cover_alt'] ?? '');
    if ($layout === 'poster') {
        $coverImage .= '<figcaption>Tap or click the poster to enlarge</figcaption>';
    }
    $feature = !empty($item['cover']) && (!array_key_exists('show_cover', $item) || $item['show_cover']) ? '<div class="post-feature post-feature--' . $layout . '"><figure class="post-cover">' . $coverImage . '</figure></div>' : '';
    $relatedHtml = implode('', array_map(fn($x) => stf_card($x, 1), array_slice($related, 0, 2)));
    $main = '<main id="main" class="post-main"><section class="post-hero"><div class="post-hero-wrap">' .
        '<a class="post-back" href="../updates.html?type=' . $kind . '">← News &amp; Events</a><div class="post-header-meta"><p class="post-kicker">' . stf_h($category) . '</p><span>Published ' . stf_h(stf_date($item['published_at'])) . '</span></div>' .
        '<h1>' . stf_h($item['title']) . '</h1><p class="post-deck">' . stf_h($item['summary']) . '</p></div></section>' .
        $feature . $eventInfo .
        '<div class="post-reading"><div class="post-reading-label"><span>' . ($kind === 'events' ? 'EVENT OVERVIEW' : 'THE STORY') . '</span><span>STF REVENUE</span></div>' .
        '<article class="post-content">' . stf_render_blocks($item) . $actionsHtml . '</article></div>' .
        '<section class="inner-section tinted post-related"><div class="inner-wrap"><p class="eyebrow red">KEEP EXPLORING <span></span></p><h2>More from STF Revenue</h2>' .
        '<div class="archive-grid">' . $relatedHtml . '</div><a class="inner-link" href="../updates.html">All news &amp; events <span>→</span></a></div></section></main>';
    $start = strpos($source, '<main id="main">');
    $end = strpos($source, '</main>', $start);
    if ($start === false || $end === false) { throw new RuntimeException('Detail template has no main section.'); }
    $source = substr($source, 0, $start) . $main . substr($source, $end + strlen('</main>'));
    if ($preview) {
        $source = str_replace('<meta name="robots" content="index,follow,max-image-preview:large">', '<meta name="robots" content="noindex,nofollow">', $source);
        $source = str_replace('<main id="main" class="post-main">', '<main id="main" class="post-main"><div class="preview-banner">Private preview · Visible to signed-in staff only</div>', $source);
        $source = preg_replace_callback('/(src|href|data-lightbox-src)="\.\.\/assets\/uploads\/(editor-[a-f0-9]{24}\.webp)"/',
            fn($m) => $m[1] . '="/post-admin/?action=image&amp;name=' . $m[2] . '"', $source);
    }
    return $source;
}

function stf_publish(): void {
    $lock = fopen(STF_PRIVATE . '/publish.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) { throw new RuntimeException('Could not lock publisher.'); }
    $rollbackDirectory = STF_PRIVATE . '/publish-rollback-' . bin2hex(random_bytes(8));
    if (!mkdir($rollbackDirectory, 0700)) { flock($lock, LOCK_UN); fclose($lock); throw new RuntimeException('Could not prepare publication rollback.'); }
    $before = [];
    $rollbackComplete = true;
    try {
        $all = array_merge(stf_entries('news', true), stf_entries('events', true));
        usort($all, fn($a, $b) => strcmp($b['published_at'], $a['published_at']));
        $neededImages = [];
        foreach ($all as $item) {
            foreach (array_merge([['path' => $item['cover'] ?? ''], ['path' => $item['cover_card'] ?? '']], $item['gallery'] ?? []) as $photo) {
                $name = stf_private_image_name($photo['path'] ?? '');
                if ($name) { $neededImages[$name] = true; }
            }
            foreach ($item['blocks'] ?? [] as $block) {
                $photos = ($block['type'] ?? '') === 'gallery' ? ($block['images'] ?? []) : [$block];
                foreach ($photos as $photo) {
                    $name = stf_private_image_name($photo['path'] ?? '');
                    if ($name) { $neededImages[$name] = true; }
                }
            }
        }
        $publicUploads = STF_PUBLIC . '/assets/uploads';
        if (!is_dir($publicUploads)) { mkdir($publicUploads, 0755, true); }
        foreach (array_keys($neededImages) as $name) {
            $encrypted = file_get_contents(STF_PRIVATE . '/uploads/' . $name . '.enc');
            if ($encrypted === false) { throw new RuntimeException('Missing private image: ' . $name); }
            stf_publish_write($publicUploads . '/' . $name, stf_decrypt_bytes($encrypted), $rollbackDirectory, $before);
        }
        foreach (['news', 'events'] as $kind) {
            $items = array_values(array_filter($all, fn($x) => $x['kind'] === $kind));
            $archive = file_get_contents(STF_PRIVATE . '/templates/' . $kind . '.html');
            if ($archive === false) { throw new RuntimeException('Archive template missing.'); }
            $cards = implode('', array_map('stf_card', $items));
            $archive = str_replace('<!-- CMS_' . strtoupper($kind) . ' -->', $cards, $archive);
            $folder = STF_PUBLIC . '/' . $kind;
            if (!is_dir($folder)) { mkdir($folder, 0755, true); }
            foreach ($items as $item) {
                $related = array_values(array_filter($items, fn($x) => $x['slug'] !== $item['slug']));
                stf_publish_write($folder . '/' . $item['slug'] . '.html', stf_detail($item, $related), $rollbackDirectory, $before);
            }
            stf_publish_write(STF_PUBLIC . '/' . $kind . '.html', $archive, $rollbackDirectory, $before);
            $keep = array_map(fn($x) => $x['slug'] . '.html', $items);
            foreach (glob($folder . '/*.html') ?: [] as $old) { if (!in_array(basename($old), $keep, true)) { stf_publish_delete($old, $rollbackDirectory, $before); } }
        }
        $hub = file_get_contents(STF_PRIVATE . '/templates/updates.html');
        if ($hub === false) { throw new RuntimeException('Updates template missing.'); }
        $cards = implode('', array_map('stf_card', $all));
        stf_publish_write(STF_PUBLIC . '/updates.html', str_replace('<!-- CMS_ALL_POSTS -->', $cards, $hub), $rollbackDirectory, $before);
        $xml = new DOMDocument();
        if (!@$xml->load(STF_PRIVATE . '/templates/sitemap.xml', LIBXML_NONET)) {
            throw new RuntimeException('Sitemap template is missing or invalid.');
        }
        $root = $xml->documentElement;
        foreach ($all as $item) {
            $url = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'url');
            $loc = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'loc', STF_BASE . $item['kind'] . '/' . $item['slug'] . '.html');
            $url->appendChild($loc); $root->appendChild($url);
        }
        stf_publish_write(STF_PUBLIC . '/sitemap.xml', $xml->saveXML(), $rollbackDirectory, $before);
        foreach (glob($publicUploads . '/editor-*.webp') ?: [] as $path) {
            if (!isset($neededImages[basename($path)])) { stf_publish_delete($path, $rollbackDirectory, $before); }
        }
    } catch (Throwable $error) {
        $rollbackComplete = stf_publish_rollback($before);
        if (!$rollbackComplete) { error_log('STF publication rollback copies retained in ' . $rollbackDirectory); }
        throw $error;
    } finally {
        if ($rollbackComplete) {
            foreach (glob($rollbackDirectory . '/*') ?: [] as $backup) { @unlink($backup); }
            @rmdir($rollbackDirectory);
        }
        flock($lock, LOCK_UN); fclose($lock);
    }
}

function stf_upload(array $file, string $preset = 'content'): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new InvalidArgumentException('Image upload failed or exceeds 8 MB.');
    }
    if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Image upload was not received securely.');
    }
    $info = getimagesize($file['tmp_name']);
    if (!$info || $info[0] > 6000 || $info[1] > 6000 || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 16000000) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG or WebP image with no more than 16 million pixels.');
    }
    $image = match ($info[2]) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG => imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_WEBP => imagecreatefromwebp($file['tmp_name']),
        default => false,
    };
    if (!$image) { throw new InvalidArgumentException('Unsupported image format.'); }
    if ($preset === 'card') {
        $width = 1200; $height = 750;
        $cropWidth = min($info[0], (int)round($info[1] * 1.6));
        $cropHeight = min($info[1], (int)round($info[0] / 1.6));
        $sourceX = (int)(($info[0] - $cropWidth) / 2);
        $sourceY = (int)(($info[1] - $cropHeight) / 2);
    } else {
        $scale = min(1, 1600 / max($info[0], $info[1]));
        $width = max(1, (int)round($info[0] * $scale));
        $height = max(1, (int)round($info[1] * $scale));
        $sourceX = 0; $sourceY = 0; $cropWidth = $info[0]; $cropHeight = $info[1];
    }
    $output = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($output, 255, 255, 255);
    imagefill($output, 0, 0, $white);
    imagecopyresampled($output, $image, 0, 0, $sourceX, $sourceY, $width, $height, $cropWidth, $cropHeight);
    $dir = STF_PRIVATE . '/uploads';
    if (!is_dir($dir)) { mkdir($dir, 0700, true); }
    $name = 'editor-' . bin2hex(random_bytes(12)) . '.webp';
    $targetBytes = $preset === 'card' ? 230 * 1024 : 480 * 1024;
    $bytes = false;
    foreach ([82, 76, 70, 64, 58, 52, 46, 40] as $quality) {
        ob_start();
        if (!imagewebp($output, null, $quality)) { ob_end_clean(); throw new RuntimeException('Could not encode uploaded image.'); }
        $bytes = ob_get_clean();
        if ($bytes !== false && strlen($bytes) <= $targetBytes) { break; }
    }
    imagedestroy($image);
    imagedestroy($output);
    if ($bytes === false) { throw new RuntimeException('Could not encode uploaded image.'); }
    $path = $dir . '/' . $name . '.enc';
    if (file_put_contents($path, stf_encrypt_bytes($bytes), LOCK_EX) === false) { throw new RuntimeException('Could not store uploaded image.'); }
    chmod($path, 0600);
    $GLOBALS['stf_request_uploads'][] = $name;
    return 'assets/uploads/' . $name;
}

function stf_secure_request(): bool {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $local = in_array($remote, ['127.0.0.1', '::1'], true) && (bool)preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/', $host);
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $local;
}

function stf_start_session(): void {
    if (!stf_secure_request()) { http_response_code(403); exit('Admin requires HTTPS.'); }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Referrer-Policy: same-origin');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') { header('Strict-Transport-Security: max-age=31536000'); }
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data: blob:; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.save_path', STF_PRIVATE . '/sessions');
    session_name('STFADMIN');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/post-admin', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    if (!empty($_SESSION['user'])) {
        $now = time();
        $stmt = stf_db()->prepare('SELECT role,approved,must_change_password,session_version FROM users WHERE username = ?');
        $stmt->execute([$_SESSION['user']]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['approved'] !== 1 || (int)$user['session_version'] !== (int)($_SESSION['session_version'] ?? 0)
            || $now - (int)($_SESSION['last_seen'] ?? 0) > 1800 || $now - (int)($_SESSION['login_at'] ?? 0) > 8 * 3600) {
            $_SESSION = []; session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['last_seen'] = $now;
            $_SESSION['role'] = $user['role'];
            $_SESSION['must_change_password'] = (bool)$user['must_change_password'];
        }
    }
}

function stf_csrf(): string { return '<input type="hidden" name="csrf" value="' . stf_h($_SESSION['csrf'] ?? '') . '">'; }

function stf_check_csrf(): void {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Invalid form token. Reload and try again.');
    }
}

function stf_login(string $username, string $password): bool {
    $db = stf_db();
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 64);
    $db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([time() - 900]);
    $username = substr($username, 0, 80);
    $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? OR username = ?');
    $stmt->execute([$ip, mb_strtolower($username)]);
    if ((int)$stmt->fetchColumn() >= 5) { return false; }
    $stmt = $db->prepare('SELECT password_hash,role,approved,must_change_password,session_version FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $account = $stmt->fetch();
    if (!$account || (int)$account['approved'] !== 1 || !password_verify($password, $account['password_hash'])) {
        $db->prepare('INSERT INTO login_attempts(ip,attempted_at,username) VALUES(?,?,?)')->execute([$ip, time(), mb_strtolower($username)]);
        return false;
    }
    $db->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?')->execute([$ip, mb_strtolower($username)]);
    if (password_needs_rehash($account['password_hash'], PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1])) {
        $db->prepare('UPDATE users SET password_hash = ? WHERE username = ?')->execute([stf_password_hash($password), $username]);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = $username;
    $_SESSION['role'] = $account['role'];
    $_SESSION['session_version'] = (int)$account['session_version'];
    $_SESSION['must_change_password'] = (bool)$account['must_change_password'];
    $_SESSION['login_at'] = $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $db->prepare('UPDATE users SET last_login_at = ? WHERE username = ?')->execute([gmdate('c'), $username]);
    return true;
}

function stf_field(string $key, int $max = 10000): string {
    if (isset($_POST[$key]) && !is_string($_POST[$key])) { throw new InvalidArgumentException("$key must be text."); }
    $value = trim((string)($_POST[$key] ?? ''));
    if (mb_strlen($value) > $max) { throw new InvalidArgumentException("$key is too long."); }
    return $value;
}

function stf_block_text(mixed $value, int $max = 10000): string {
    if (!is_string($value) || mb_strlen($value) > $max) { throw new InvalidArgumentException('A content block contains invalid or oversized text.'); }
    return trim($value);
}

function stf_post_categories(): array {
    $raw = $_POST['categories'] ?? [];
    if (!is_array($raw)) { throw new InvalidArgumentException('Categories must be a list.'); }
    $raw[] = stf_field('category_input', 40);
    $categories = []; $seen = [];
    foreach ($raw as $value) {
        $name = stf_block_text($value, 40);
        if ($name === '') { continue; }
        $key = mb_strtolower($name);
        if (isset($seen[$key])) { continue; }
        $seen[$key] = true; $categories[] = $name;
    }
    if (count($categories) > 8) { throw new InvalidArgumentException('Choose up to eight categories.'); }
    return $categories ?: ['News'];
}

function stf_block_file(string $field, string $id, ?int $index = null): array {
    $files = $_FILES[$field] ?? [];
    $name = $files['name'][$id] ?? null;
    if ($index !== null) { $name = $name[$index] ?? null; }
    if ($name === null) { return []; }
    $part = static function(string $key) use ($files, $id, $index): mixed {
        $value = $files[$key][$id] ?? null;
        return $index === null ? $value : ($value[$index] ?? null);
    };
    return ['name' => $name, 'tmp_name' => $part('tmp_name'), 'size' => $part('size'), 'error' => $part('error')];
}

function stf_save_blocks(): array {
    $posted = $_POST['blocks'] ?? [];
    if (!is_array($posted) || count($posted) > 40) { throw new InvalidArgumentException('A post may contain up to 40 content blocks.'); }
    $blocks = [];
    foreach ($posted as $id => $row) {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,30}$/', (string)$id) || !is_array($row)) { throw new InvalidArgumentException('Invalid content block.'); }
        $type = stf_block_text($row['type'] ?? '', 20);
        if ($type === 'text') {
            $value = stf_block_text($row['text'] ?? '', 100000);
            if ($value !== '') { $blocks[] = ['type' => 'text', 'text' => $value]; }
        } elseif ($type === 'image') {
            $path = stf_block_text($row['path'] ?? '', 250);
            $upload = stf_upload(stf_block_file('block_image', (string)$id));
            if ($upload) { $path = $upload; }
            if ($path === '') { continue; }
            if (!preg_match('#^assets/[a-zA-Z0-9/_-]+\.webp$#', $path)) { throw new InvalidArgumentException('Invalid image path.'); }
            $alt = stf_block_text($row['alt'] ?? '', 180);
            if ($alt === '') { throw new InvalidArgumentException('Add a description to each image block.'); }
            $size = stf_block_text($row['size'] ?? 'full', 10);
            if (!in_array($size, ['small', 'medium', 'full'], true)) { throw new InvalidArgumentException('Choose a valid image size.'); }
            $align = stf_block_text($row['align'] ?? 'center', 10);
            if (!in_array($align, ['left', 'center', 'right'], true)) { throw new InvalidArgumentException('Choose a valid image alignment.'); }
            $blocks[] = ['type' => 'image', 'path' => $path, 'alt' => $alt, 'caption' => stf_block_text($row['caption'] ?? '', 300), 'size' => $size, 'align' => $align];
        } elseif ($type === 'gallery') {
            $images = [];
            foreach ($row['images'] ?? [] as $i => $photo) {
                if (!is_array($photo) || !empty($photo['remove'])) { continue; }
                $path = stf_block_text($photo['path'] ?? '', 250);
                if (!preg_match('#^assets/[a-zA-Z0-9/_-]+\.webp$#', $path)) { throw new InvalidArgumentException('Invalid gallery image path.'); }
                $alt = stf_block_text($photo['alt'] ?? '', 180);
                if ($alt === '') { throw new InvalidArgumentException('Add a description to each gallery image.'); }
                $images[] = ['path' => $path, 'alt' => $alt, 'caption' => stf_block_text($photo['caption'] ?? '', 300)];
            }
            $names = $_FILES['block_gallery']['name'][$id] ?? [];
            if (is_array($names)) {
                foreach (array_keys($names) as $i) {
                    $file = stf_block_file('block_gallery', (string)$id, (int)$i);
                    $path = stf_upload($file);
                    if ($path) { $images[] = ['path' => $path, 'alt' => mb_substr(pathinfo((string)$file['name'], PATHINFO_FILENAME) ?: 'Gallery photo', 0, 180), 'caption' => '']; }
                }
            }
            if (count($images) > 20) { throw new InvalidArgumentException('A gallery may contain up to 20 images.'); }
            if ($images) {
                $columns = stf_block_text($row['columns'] ?? '2', 1);
                if (!in_array($columns, ['2', '3'], true)) { throw new InvalidArgumentException('Choose two or three gallery columns.'); }
                $blocks[] = ['type' => 'gallery', 'images' => $images, 'columns' => (int)$columns];
            }
        } elseif ($type === 'details') {
            $lines = preg_split('/\r?\n/', stf_block_text($row['lines'] ?? '', 3000));
            $rows = [];
            foreach ($lines as $line) {
                if (trim($line) === '') { continue; }
                $parts = explode('|', $line, 2);
                if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') { throw new InvalidArgumentException('Write each detail as Label | Value.'); }
                $rows[] = ['label' => mb_substr(trim($parts[0]), 0, 50), 'value' => mb_substr(trim($parts[1]), 0, 250)];
            }
            if (count($rows) > 12) { throw new InvalidArgumentException('A details block may contain up to 12 rows.'); }
            if ($rows) { $blocks[] = ['type' => 'details', 'title' => stf_block_text($row['title'] ?? 'Details', 100), 'rows' => $rows]; }
        } elseif ($type === 'button') {
            $label = stf_block_text($row['label'] ?? '', 80);
            $url = stf_block_text($row['url'] ?? '', 1000);
            if ($label === '' && $url === '') { continue; }
            if ($label === '' || !stf_url($url)) { throw new InvalidArgumentException('Each button needs a label and a full https link.'); }
            $style = stf_block_text($row['style'] ?? 'solid', 10);
            if (!in_array($style, ['solid', 'outline'], true)) { throw new InvalidArgumentException('Choose a valid button style.'); }
            $icon = stf_block_text($row['icon'] ?? 'link', 20);
            if (!in_array($icon, ['none', 'whatsapp', 'instagram', 'facebook', 'calendar', 'email', 'link'], true)) { throw new InvalidArgumentException('Choose a valid button icon.'); }
            if ($icon === 'whatsapp' && !in_array(strtolower(parse_url($url, PHP_URL_HOST) ?: ''), ['wa.me', 'api.whatsapp.com'], true)) {
                throw new InvalidArgumentException('WhatsApp buttons need a wa.me or api.whatsapp.com link.');
            }
            $message = stf_block_text($row['message'] ?? '', 300);
            $expires = stf_block_text($row['expires_at'] ?? '', 16);
            if ($expires !== '' && !stf_button_expiry($expires)) { throw new InvalidArgumentException('Choose a valid button expiry date and time.'); }
            $blocks[] = ['type' => 'button', 'label' => $label, 'url' => $url, 'style' => $style, 'icon' => $icon, 'message' => $message, 'expires_at' => $expires];
        } else { throw new InvalidArgumentException('Unknown content block type.'); }
    }
    return $blocks;
}

function stf_save_form(bool $persist = true): array {
    $uploadOffset = count($GLOBALS['stf_request_uploads'] ?? []);
    $stored = false;
    try {
        $kind = stf_field('kind', 10);
        if (!in_array($kind, ['news', 'events'], true)) { throw new InvalidArgumentException('Invalid content type.'); }
        $original = stf_field('slug', 100);
        if ($original !== '' && !preg_match('/^[a-z0-9-]+$/', $original)) { throw new InvalidArgumentException('Invalid entry ID.'); }
        $existing = $original ? stf_entry($kind, $original) : null;
        if ($original && !$existing) { throw new InvalidArgumentException('Entry not found.'); }
        $duplicate = stf_field('duplicate', 100);
        if ($duplicate !== '' && !preg_match('/^[a-z0-9-]+$/', $duplicate)) { throw new InvalidArgumentException('Invalid source entry.'); }
        $source = !$original && $duplicate ? stf_entry($kind, $duplicate) : null;
        if ($duplicate && !$source) { throw new InvalidArgumentException('Source entry not found.'); }
        $data = $existing ?? $source ?? [];
        foreach (['title' => 160, 'summary' => 350, 'published_at' => 10, 'category' => 70, 'cover_alt' => 180,
                  'body' => 100000, 'source_url' => 1000, 'start_date' => 10, 'end_date' => 10, 'time' => 100,
                  'venue' => 200, 'city' => 150, 'registration_url' => 1000] as $field => $max) {
            $data[$field] = stf_field($field, $max);
        }
        foreach (['title', 'summary', 'published_at'] as $required) {
            if ($data[$required] === '') { throw new InvalidArgumentException("Please complete $required."); }
        }
        if ($kind === 'news') {
            $data['categories'] = stf_post_categories();
            $data['category'] = $data['categories'][0];
        }
        if (!stf_date($data['published_at'])) { throw new InvalidArgumentException('Choose a valid publication date.'); }
        if ($kind === 'events' && (($data['start_date'] && !stf_date($data['start_date'])) || ($data['end_date'] && !stf_date($data['end_date'])))) {
            throw new InvalidArgumentException('Choose valid event dates.');
        }
        if ($kind === 'events' && $data['end_date'] && !$data['start_date']) {
            throw new InvalidArgumentException('Add a start date before an end date.');
        }
        if ($kind === 'events' && $data['end_date'] && $data['end_date'] < $data['start_date']) {
            throw new InvalidArgumentException('End date must follow start date.');
        }
        foreach (['source_url', 'registration_url'] as $field) {
            if ($data[$field] !== '' && !stf_url($data[$field])) { throw new InvalidArgumentException("$field must be a full http or https URL."); }
        }
        $removePublicCover = !empty($_POST['remove_public_cover']);
        if ($removePublicCover) { unset($data['cover'], $data['cover_card']); }
        $cover = stf_upload($_FILES['cover_file'] ?? []);
        if ($cover) { $data['cover'] = $cover; }
        if (!empty($_POST['remove_admin_feature'])) { unset($data['admin_feature']); }
        $adminFeature = stf_upload($_FILES['admin_feature_file'] ?? [], 'card');
        if ($adminFeature) { $data['admin_feature'] = $adminFeature; }
        $cropFile = $_FILES['cover_crop_file'] ?? [];
        if ($cover || (!$removePublicCover && ($cropFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
            $card = stf_upload(($cropFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $cropFile : ($_FILES['cover_file'] ?? []), 'card');
            if ($card) { $data['cover_card'] = $card; }
        }
        if (!empty($data['cover']) && $data['cover_alt'] === '') { throw new InvalidArgumentException('Add a description for the cover photo.'); }
        $layout = stf_field('cover_layout', 10);
        if (!in_array($layout, ['auto', 'wide', 'square', 'poster'], true)) { throw new InvalidArgumentException('Choose a valid cover presentation.'); }
        if ($layout === 'auto') {
            $info = $cover && is_uploaded_file($_FILES['cover_file']['tmp_name'] ?? '') ? getimagesize($_FILES['cover_file']['tmp_name']) : false;
            $ratio = $info ? $info[0] / $info[1] : 0;
            $layout = $info ? ($ratio < .9 ? 'poster' : ($ratio < 1.18 ? 'square' : 'wide')) : ($existing['cover_layout'] ?? 'wide');
        }
        $data['cover_layout'] = $layout;
        $data['show_cover'] = !empty($_POST['show_cover']);
        if ($kind === 'events') { $data['show_event_info'] = !empty($_POST['show_event_info']); }
        $data['blocks'] = stf_save_blocks();
        if (!$data['blocks']) { throw new InvalidArgumentException('Add at least one content block.'); }
        $data['body'] = implode("\n\n", array_map(fn($block) => $block['text'], array_filter($data['blocks'], fn($block) => $block['type'] === 'text')));
        $data['gallery'] = [];
        $data['draft'] = stf_field('status', 20) !== 'published';
        $slug = $original ?: stf_slug($data['title']);
        if (!$original && stf_entry($kind, $slug)) { $slug .= '-' . bin2hex(random_bytes(3)); }
        if ($persist) {
            $actor = (string)($_SESSION['user'] ?? 'system');
            $now = gmdate('c');
            $data['created_by'] = $existing['created_by'] ?? ($existing ? 'Imported' : $actor);
            $data['created_at'] = $existing['created_at'] ?? ($existing ? '' : $now);
            $data['updated_by'] = $actor;
            $data['updated_at'] = $now;
            $data['published_by'] = $existing['published_by'] ?? ($existing && empty($existing['draft']) ? 'Imported' : '');
            if (!$data['draft'] && !$data['published_by']) { $data['published_by'] = $actor; }
            $history = $existing['history'] ?? [];
            $history[] = ['at' => $now, 'by' => $actor, 'action' => !$existing ? 'Created' : ($data['draft'] ? 'Saved draft' : 'Updated')];
            $data['history'] = array_slice($history, -30);
            stf_save_with_revision($kind, $slug, $data, $existing);
            $stored = true;
            stf_publish();
        }
        return [$kind, $slug, $data];
    } catch (Throwable $error) {
        if (!$stored) {
            foreach (array_slice($GLOBALS['stf_request_uploads'] ?? [], $uploadOffset) as $name) {
                @unlink(STF_PRIVATE . '/uploads/' . $name . '.enc');
            }
            $GLOBALS['stf_request_uploads'] = array_slice($GLOBALS['stf_request_uploads'] ?? [], 0, $uploadOffset);
        }
        if ($persist && !($error instanceof InvalidArgumentException)) {
            stf_admin_alert('Post save or publishing failed', ($kind ?? 'unknown') . '/' . ($slug ?? 'new') . ': ' . $error->getMessage());
        }
        throw $error;
    }
}

function stf_layout(string $title, string $body, bool $signedIn = true): void {
    $logoutIcon = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>';
    $languages = '<div class="admin-language-switch" role="group" aria-label="Interface language"><button type="button" data-admin-lang="en" aria-pressed="true">EN</button><button type="button" data-admin-lang="ms" aria-pressed="false">BM</button><button type="button" data-admin-lang="zh-Hans" aria-pressed="false">中文</button></div>';
    $nav = $signedIn ? '<nav class="admin-nav" aria-label="Post Admin"><a href="/post-admin/">Dashboard</a><a href="/post-admin/?action=new_post">New post</a><a href="/updates.html" target="_blank" rel="noopener">Website ↗</a><a href="/post-admin/?action=profile">Profile</a>' . $languages . '<form method="post" action="/post-admin/"><input type="hidden" name="action" value="logout">' . stf_csrf() . '<button class="logout-button" type="submit" aria-label="Log out" title="Log out">' . $logoutIcon . '</button></form></nav>' : $languages;
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . stf_h($title) . ' | STF Revenue Post Admin</title><link rel="stylesheet" href="/post-admin/editor.css"><style>
    :root{--red:#8f1228;--ink:#281b1e;--line:#e8d9d6;--bg:#faf6f3}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,-apple-system,Segoe UI,sans-serif}a{color:var(--red);text-decoration:none}a:hover{text-decoration:underline}header{background:#fff;border-bottom:1px solid var(--line);padding:18px clamp(20px,4vw,60px);display:flex;align-items:center;justify-content:space-between;gap:30px;flex-wrap:wrap}header img{width:145px;height:auto}nav{display:flex;align-items:center;gap:22px;flex-wrap:wrap;font-size:14px;font-weight:600}nav form{margin:0}.text-button{background:none;border:0;color:var(--red);font:inherit;cursor:pointer}main{max-width:1160px;margin:55px auto 100px;padding:0 24px}h1,h2{font-family:Georgia,serif;line-height:1.07;letter-spacing:-.025em}h1{font-size:clamp(43px,5vw,65px);margin:0 0 14px}h2{font-size:30px}.lede{color:#6e5b5f;max-width:700px;margin:0 0 36px}.panel{background:#fff;border:1px solid var(--line);border-radius:22px;padding:clamp(24px,3vw,42px);box-shadow:0 15px 35px #32141b0b;margin-bottom:25px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px}.row{display:grid;grid-template-columns:1fr auto;gap:20px;align-items:center;border-top:1px solid var(--line);padding:22px 0}.row h3{margin:0 0 5px;font:600 25px/1.18 Georgia,serif}.row p{margin:0;color:#6e5b5f;font-size:14px}.pill{display:inline-block;background:#f7e9e9;color:var(--red);border-radius:99px;padding:5px 11px;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}.pill.draft{background:#f1eeeb;color:#6e5b5f}.button{display:inline-block;border:0;background:var(--red);color:#fff;padding:12px 21px;border-radius:99px;font:600 14px system-ui;cursor:pointer;white-space:nowrap}.button:hover{background:#68101e;text-decoration:none}.button.secondary{background:#fff;color:var(--red);border:1px solid var(--red)}.actions{display:flex;gap:10px;flex-wrap:wrap;margin:25px 0}.admin-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 24px;padding:5px;background:#f4e9e6;border-radius:999px;width:max-content;max-width:100%}.admin-tabs a{padding:9px 19px;border-radius:999px;font-size:14px;font-weight:700;white-space:nowrap}.admin-tabs a.active{background:var(--red);color:#fff;box-shadow:0 5px 15px #5e112124}.field{display:block;margin-bottom:21px;font-size:14px;font-weight:700}.field input,.field textarea,.field select{display:block;margin-top:8px;width:100%;padding:13px 14px;border:1px solid #d6c6c3;border-radius:9px;background:#fffdfa;color:var(--ink);font:16px/1.5 system-ui}.field textarea{min-height:115px;resize:vertical}.field textarea.body{min-height:340px}.field small{display:block;color:#806d70;font-weight:400;margin-top:6px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 22px}.notice{padding:15px 18px;border-radius:10px;background:#f5e8dd;color:#6a342a;margin-bottom:24px}.notice.error{background:#ffe8e8;color:#8e1026}.photo{display:flex;gap:18px;align-items:center;padding:15px 0;border-top:1px solid var(--line)}.photo img{width:135px;height:90px;object-fit:cover;border-radius:8px}.photo-fields{flex:1}.muted{color:#74666a}.login{max-width:520px;margin:10vh auto}.login h1{font-size:50px}.preview-banner{position:sticky;top:0;z-index:50;background:#8f1228;color:#fff;text-align:center;padding:12px;font:700 14px system-ui}@media(max-width:700px){main{margin:35px auto 70px}.grid,.form-grid{grid-template-columns:1fr}.row{grid-template-columns:1fr}.photo{align-items:flex-start;flex-direction:column}.photo img{width:100%;height:180px}}
    </style></head><body><header><a class="admin-brand" href="/post-admin/" aria-label="STF Revenue Post Admin"><img src="/assets/stf-logo.webp" alt="STF Revenue" width="300" height="134"><span class="admin-brand-label">POST ADMIN</span></a>' . $nav . '</header><main>' . $body . '</main><script src="/post-admin/admin-i18n.js" defer></script>' . ($signedIn ? '<script src="/post-admin/editor.js" defer></script>' : '') . '</body></html>';
}

function stf_login_page(?string $error = null): void {
    $message = $error ? '<div class="notice error">' . stf_h($error) . '</div>' : '';
    stf_layout('Post Admin sign in', '<div class="login"><p class="pill">STF Revenue · Post Admin</p><h1>Welcome back.</h1><p class="lede">Sign in to manage News &amp; Events. Your drafts stay private until you publish them.</p>' . $message .
        '<form class="panel" method="post" action="/post-admin/"><input type="hidden" name="action" value="login">' . stf_csrf() .
        '<label class="field">Username<input name="username" autocomplete="username" placeholder="postadmin or staff username" required></label><label class="field">Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button" type="submit">Sign in →</button></form></div>', false);
}

function stf_password_form(): string {
    return '<form class="panel account-form profile-password-form" method="post" action="/post-admin/"><input type="hidden" name="action" value="change_password">' . stf_csrf() .
        '<label class="field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>' .
        '<label class="field">New password<input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>' .
        '<label class="field">Confirm new password<input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></label>' .
        '<button class="button" type="submit">Update password →</button></form>';
}

function stf_password_page(?string $error = null): void {
    $notice = $error ? '<div class="notice error">' . stf_h($error) . '</div>' : '';
    stf_layout('Set password', '<p class="pill">Account security</p><h1>Set your own password.</h1><p class="lede">Your temporary password must be changed before you can use Post Admin.</p>' . $notice . stf_password_form());
}

function stf_settings_content(): string {
    stf_require_admin();
    $users = stf_db()->query('SELECT username,email_cipher,role,approved,must_change_password,created_at,created_by,last_login_at FROM users ORDER BY username')->fetchAll();
    $rows = '';
    foreach ($users as $user) {
        $user['email'] = stf_user_email($user['email_cipher']);
        $username = $user['username'];
        $status = (int)$user['approved'];
        $statusLabel = $status === 1 ? (!empty($user['must_change_password']) ? 'Active · password change due' : 'Active') : ($status === 0 ? 'Pending approval' : 'Suspended');
        $same = $username === ($_SESSION['user'] ?? '');
        $actions = '';
        if ($status !== 1) {
            $actions .= '<form method="post"><input type="hidden" name="action" value="approve_user"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<button class="button" type="submit">Approve access</button></form>';
        } elseif (!$same) {
            $actions .= '<form method="post"><input type="hidden" name="action" value="suspend_user"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<button class="button secondary" type="submit">Suspend access</button></form>';
        }
        if ($status === 1 && $user['email'] !== '') {
            $actions .= '<form method="post"><input type="hidden" name="action" value="resend_user_email"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<button class="button secondary" type="submit">Send access email</button></form>';
        }
        $options = '';
        foreach (['editor' => 'Editor · posts only', 'admin' => 'Administrator · users and posts'] as $role => $label) {
            $options .= '<option value="' . $role . '"' . ($user['role'] === $role ? ' selected' : '') . '>' . $label . '</option>';
        }
        $roleForm = $same ? '' : '<form method="post"><input type="hidden" name="action" value="set_role"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<label class="field">Role<select name="role">' . $options . '</select></label><button class="button secondary" type="submit">Update role</button></form>';
        $emailForm = '<form method="post"><input type="hidden" name="action" value="set_user_email"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<label class="field">Notification email<input type="email" name="email" value="' . stf_h($user['email']) . '" maxlength="254" autocomplete="off" required></label><button class="button secondary" type="submit">Save email</button></form>';
        $resetForm = $same ? '' : '<form method="post"><input type="hidden" name="action" value="reset_user_password"><input type="hidden" name="target" value="' . stf_h($username) . '">' . stf_csrf() . '<label class="field">New temporary password<input type="password" name="temporary_password" minlength="12" autocomplete="new-password" required></label><button class="button secondary" type="submit">Reset password</button></form>';
        $rows .= '<article class="staff-user"><div><strong>' . stf_h($username) . '</strong><span class="staff-status">' . stf_h($statusLabel) . '</span><p><span>' . stf_h(ucfirst($user['role'])) . '</span> · <span>' . stf_h($user['email'] ?: 'No email set') . '</span> · <span>Last sign-in:</span> <span>' . stf_h($user['last_login_at'] ?: 'Never') . '</span></p></div><div class="staff-actions">' . $actions . '</div><details class="staff-details"><summary>Account details and controls</summary><p><span>Created</span> ' . stf_h($user['created_at'] ?: 'before user management') . ' <span>by</span> ' . stf_h($user['created_by'] ?: 'setup') . '</p>' . $emailForm . $roleForm . $resetForm . '</details></article>';
    }
    $activity = '';
    foreach (stf_db()->query('SELECT actor,action,target,occurred_at FROM user_activity ORDER BY id DESC LIMIT 20') as $entry) {
        $activity .= '<li>' . stf_h($entry['actor']) . ' · ' . stf_h($entry['action']) . ' · ' . stf_h($entry['target']) . ' · ' . stf_h($entry['occurred_at']) . '</li>';
    }
    return '<section class="profile-section" id="users"><p class="pill">Administration</p><h2>Users &amp; access</h2><p class="lede">Add staff accounts, approve access and manage roles. Editors can manage posts but cannot manage users.</p>' .
        '<section class="panel"><h2>Add a staff user</h2><p class="panel-intro">Create a pending account with a notification email, then approve it. STF sends an access notice on approval. Share the temporary password privately; the user must replace it at first sign-in.</p>' .
        '<form method="post" class="account-form"><input type="hidden" name="action" value="add_user">' . stf_csrf() .
        '<label class="field">Username<input name="new_username" pattern="[A-Za-z0-9_.-]{3,40}" minlength="3" maxlength="40" autocomplete="off" required><small>3–40 letters, numbers, dots, hyphens or underscores.</small></label>' .
        '<label class="field">Staff email<input type="email" name="email" maxlength="254" autocomplete="off" required><small>Used only for account notifications. Approval, not email confirmation, controls access.</small></label>' .
        '<label class="field">Temporary password<input id="temporary-password" type="password" name="temporary_password" minlength="12" autocomplete="new-password" required></label>' .
        '<div class="password-tools"><button type="button" class="button secondary" id="generate-password">Generate strong password</button><label><input type="checkbox" id="show-temporary-password"> Show password</label></div>' .
        '<label class="field">Role<select name="role"><option value="editor">Editor · posts only</option><option value="admin">Administrator · users and posts</option></select></label>' .
        '<button class="button" type="submit">Create pending user →</button></form></section>' .
        '<section class="panel"><h2>Staff accounts</h2><div class="staff-list">' . $rows . '</div></section>' .
        '<details class="panel editor-options"><summary>Recent user activity</summary><ol class="user-activity">' . ($activity ?: '<li>No user changes yet.</li>') . '</ol></details></section>';
}

function stf_profile_page(?string $error = null): void {
    $username = (string)$_SESSION['user'];
    $stmt = stf_db()->prepare('SELECT username,email_cipher,role,created_at,last_login_at FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) { http_response_code(403); exit('Account not found.'); }
    $user['email'] = stf_user_email($user['email_cipher']);
    $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
    $notice = $error ? '<div class="notice error">' . stf_h($error) . '</div>' : ($flash ? '<div class="notice">' . stf_h($flash) . '</div>' : '');
    $isAdmin = $user['role'] === 'admin';
    $menu = '<div class="profile-jump"><a href="#account">My details</a><a href="#password">Password</a>' . ($isAdmin ? '<a href="#users">Staff users</a>' : '') . '</div>';
    $lastSignIn = $user['last_login_at'] ? (new DateTimeImmutable($user['last_login_at']))->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'))->format('j M Y, g:i A') . ' MYT' : 'Not recorded';
    $accountDetails = '<div class="panel profile-card"><div class="profile-avatar" aria-hidden="true">' . stf_h(strtoupper(substr($username, 0, 1))) . '</div><div class="profile-identity"><strong>' . stf_h($username) . '</strong><span>' . stf_h(ucfirst($user['role'])) . ' account</span></div><dl class="profile-facts"><div><dt>Username</dt><dd>' . stf_h($username) . '</dd></div><div><dt>Notification email</dt><dd>' . stf_h($user['email'] ?: 'Not set') . '</dd></div><div><dt>Last sign-in</dt><dd>' . stf_h($lastSignIn) . '</dd></div></dl></div>';
    $accountEmail = '<form class="panel account-form" method="post" action="/post-admin/"><input type="hidden" name="action" value="update_profile_email">' . stf_csrf() . '<h3>Update my email</h3><p class="panel-intro">Account notices go to this address. Confirm your password before changing it.</p><label class="field">Email address<input type="email" name="email" value="' . stf_h($user['email']) . '" maxlength="254" autocomplete="email" required></label><label class="field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label><button class="button secondary" type="submit">Save email</button></form>';
    $account = '<section class="profile-section" id="account"><h2>My details</h2><div class="profile-account-grid">' . $accountDetails . $accountEmail . '</div></section>';
    $password = '<section class="profile-section" id="password"><h2>Change password</h2><p class="lede">Use a unique password of at least 12 characters.</p>' . stf_password_form() . '</section>';
    stf_layout('My profile', '<p class="pill">Post Admin account</p><h1>My profile</h1><p class="lede"><span>Manage your account details and sign-in password.</span>' . ($isAdmin ? ' <span>Staff access controls are below.</span>' : '') . '</p>' . $notice . $menu . $account . $password . ($isAdmin ? stf_settings_content() : ''));
}

function stf_update_profile_email(): string {
    $email = strtolower(stf_field('email', 254));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Enter a valid email address.'); }
    $username = (string)$_SESSION['user'];
    $stmt = stf_db()->prepare('SELECT email_cipher,password_hash FROM users WHERE username = ?'); $stmt->execute([$username]);
    $account = $stmt->fetch();
    if (!$account || !password_verify(stf_field('current_password', 1024), $account['password_hash'])) {
        throw new InvalidArgumentException('Current password is incorrect.');
    }
    if (stf_user_email($account['email_cipher']) === $email) { return 'Email is unchanged.'; }
    $stmt = stf_db()->prepare('SELECT 1 FROM users WHERE email_lookup = ? AND username <> ?'); $stmt->execute([stf_email_lookup($email), $username]);
    if ($stmt->fetchColumn()) { throw new InvalidArgumentException('That email is already assigned to another user.'); }
    stf_db()->prepare('UPDATE users SET email = \'\', email_cipher = ?, email_lookup = ? WHERE username = ?')
        ->execute([stf_email_cipher($email), stf_email_lookup($email), $username]);
    stf_user_audit('Updated own notification email', $username);
    return 'Profile email updated.';
}

function stf_new_post_page(): void {
    $storyIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h10l4 4v12H5zM14 4v5h5M8 13h8M8 17h6"/></svg>';
    $eventIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h6"/></svg>';
    stf_layout('New post', '<p class="pill">Create content</p><h1>What would you like to post?</h1><p class="lede">Choose the format first. Both options use the same editor, preview and publishing steps.</p><div class="new-post-grid"><a class="panel new-post-card" href="/post-admin/?action=edit&kind=news"><span class="new-post-symbol">' . $storyIcon . '</span><span class="new-post-type">News &amp; Insights</span><strong>Post a story</strong><span>Share an update, guide or announcement.</span><span class="new-post-arrow" aria-hidden="true">Continue →</span></a><a class="panel new-post-card" href="/post-admin/?action=edit&kind=events"><span class="new-post-symbol">' . $eventIcon . '</span><span class="new-post-type">Events</span><strong>Post an event</strong><span>Add event details, a location and registration information.</span><span class="new-post-arrow" aria-hidden="true">Continue →</span></a></div>');
}

function stf_user_action(string $action): string {
    stf_require_admin();
    $db = stf_db();
    if ($action === 'add_user') {
        $username = stf_field('new_username', 40);
        $email = strtolower(stf_field('email', 254));
        $password = stf_field('temporary_password', 1024);
        $role = stf_field('role', 10);
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) { throw new InvalidArgumentException('Choose a valid username.'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Enter a valid staff email.'); }
        if (strlen($password) < 12) { throw new InvalidArgumentException('Temporary password must have at least 12 characters.'); }
        if (!in_array($role, ['editor', 'admin'], true)) { throw new InvalidArgumentException('Choose a valid role.'); }
        $stmt = $db->prepare('SELECT 1 FROM users WHERE username = ?'); $stmt->execute([$username]);
        if ($stmt->fetchColumn()) { throw new InvalidArgumentException('That username is already in use.'); }
        $stmt = $db->prepare('SELECT 1 FROM users WHERE email_lookup = ?'); $stmt->execute([stf_email_lookup($email)]);
        if ($stmt->fetchColumn()) { throw new InvalidArgumentException('That email is already assigned to another user.'); }
        $db->prepare('INSERT INTO users(username,email_cipher,email_lookup,password_hash,role,approved,must_change_password,session_version,created_at,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)')
            ->execute([$username, stf_email_cipher($email), stf_email_lookup($email), stf_password_hash($password), $role, 0, 1, 1, gmdate('c'), $_SESSION['user']]);
        stf_user_audit('Created pending ' . $role, $username);
        return 'Pending user created. Approve access to send the notification email and allow sign-in.';
    }
    $target = stf_field('target', 40);
    $stmt = $db->prepare('SELECT username,email_cipher,role,approved FROM users WHERE username = ?'); $stmt->execute([$target]);
    $user = $stmt->fetch();
    if (!$user) { throw new InvalidArgumentException('User not found.'); }
    $user['email'] = stf_user_email($user['email_cipher']);
    if ($action === 'approve_user') {
        if ((int)$user['approved'] === 1) { return 'User is already active.'; }
        $db->prepare('UPDATE users SET approved = 1, session_version = session_version + 1 WHERE username = ?')->execute([$target]);
        stf_user_audit('Approved access', $target);
        return 'User approved and can now sign in. ' . stf_notify_staff($target, $user['email'], 'approval');
    }
    if ($action === 'suspend_user') {
        if ($target === $_SESSION['user']) { throw new InvalidArgumentException('You cannot suspend your own account.'); }
        $db->prepare('UPDATE users SET approved = 2, session_version = session_version + 1 WHERE username = ?')->execute([$target]);
        stf_user_audit('Suspended access', $target);
        return 'User access suspended.';
    }
    if ($action === 'set_role') {
        $role = stf_field('role', 10);
        if (!in_array($role, ['editor', 'admin'], true)) { throw new InvalidArgumentException('Choose a valid role.'); }
        if ($target === $_SESSION['user'] && $role !== 'admin') { throw new InvalidArgumentException('You cannot remove your own administrator access.'); }
        if ($user['role'] === $role) { return 'Role is unchanged.'; }
        $db->prepare('UPDATE users SET role = ?, session_version = session_version + 1 WHERE username = ?')->execute([$role, $target]);
        stf_user_audit('Changed role to ' . $role, $target);
        return 'User role updated.';
    }
    if ($action === 'set_user_email') {
        $email = strtolower(stf_field('email', 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Enter a valid staff email.'); }
        if ($user['email'] === $email) { return 'Email is unchanged.'; }
        $stmt = $db->prepare('SELECT 1 FROM users WHERE email_lookup = ? AND username <> ?'); $stmt->execute([stf_email_lookup($email), $target]);
        if ($stmt->fetchColumn()) { throw new InvalidArgumentException('That email is already assigned to another user.'); }
        $db->prepare('UPDATE users SET email = \'\', email_cipher = ?, email_lookup = ? WHERE username = ?')
            ->execute([stf_email_cipher($email), stf_email_lookup($email), $target]);
        stf_user_audit('Changed notification email', $target);
        return 'Notification email saved.';
    }
    if ($action === 'resend_user_email') {
        if ((int)$user['approved'] !== 1) { throw new InvalidArgumentException('Approve this account before sending an access email.'); }
        return stf_notify_staff($target, $user['email'], 'approval');
    }
    if ($action === 'reset_user_password') {
        if ($target === $_SESSION['user']) { throw new InvalidArgumentException('Use Change password for your own account.'); }
        $password = stf_field('temporary_password', 1024);
        if (strlen($password) < 12) { throw new InvalidArgumentException('Temporary password must have at least 12 characters.'); }
        $db->prepare('UPDATE users SET password_hash = ?, must_change_password = 1, session_version = session_version + 1 WHERE username = ?')
            ->execute([stf_password_hash($password), $target]);
        stf_user_audit('Reset temporary password', $target);
        return 'Temporary password saved. The user must replace it at next sign-in. ' . stf_notify_staff($target, $user['email'], 'reset');
    }
    throw new InvalidArgumentException('Unknown user action.');
}

function stf_change_password(): void {
    $current = stf_field('current_password', 1024);
    $new = stf_field('new_password', 1024);
    $confirm = stf_field('confirm_password', 1024);
    $username = (string)$_SESSION['user'];
    $stmt = stf_db()->prepare('SELECT password_hash FROM users WHERE username = ?'); $stmt->execute([$username]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) { throw new InvalidArgumentException('Current password is incorrect.'); }
    if (strlen($new) < 12 || $new !== $confirm || password_verify($new, $hash)) {
        throw new InvalidArgumentException('Choose a different password of at least 12 characters and confirm it.');
    }
    stf_db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE username = ?')
        ->execute([stf_password_hash($new), $username]);
    $_SESSION['session_version']++;
    $_SESSION['must_change_password'] = false;
    session_regenerate_id(true);
    stf_user_audit('Changed password', $username);
}

function stf_admin_alerts_content(): string {
    if (($_SESSION['role'] ?? '') !== 'admin') { return ''; }
    $alerts = stf_db()->query("SELECT id,created_at,actor,subject,detail FROM admin_alerts WHERE reviewed_at = '' ORDER BY id DESC LIMIT 20")->fetchAll();
    $recipientCount = (int)stf_db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND approved = 1 AND email_cipher <> ''")->fetchColumn();
    $mailReady = strtolower((string)getenv('STF_MAIL_MODE')) === 'smtp';
    foreach (['STF_SMTP_HOST', 'STF_SMTP_USER', 'STF_SMTP_PASSWORD', 'STF_SMTP_FROM'] as $setting) {
        if (!getenv($setting)) { $mailReady = false; }
    }
    $setup = '';
    if ($recipientCount === 0) { $setup .= '<p class="notice">Add an administrator email in Profile to receive issue notifications.</p>'; }
    if (!$mailReady) { $setup .= '<p class="notice">Email alerts are pending STF SMTP configuration. Dashboard alerts still work.</p>'; }
    if (!$alerts && $setup === '') { return ''; }
    $rows = '';
    foreach ($alerts as $alert) {
        $rows .= '<div class="row"><div><strong>' . stf_h($alert['subject']) . '</strong><p>' . stf_h($alert['created_at']) . ' · ' . stf_h($alert['actor']) . '</p><p>' . stf_h($alert['detail']) . '</p></div>' .
            '<form method="post" action="/post-admin/"><input type="hidden" name="action" value="review_alert"><input type="hidden" name="alert_id" value="' . (int)$alert['id'] . '">' . stf_csrf() . '<button class="button secondary" type="submit">Mark reviewed</button></form></div>';
    }
    return '<section class="panel" id="admin-alerts"><p class="pill">Administrator review</p><h2>Issues needing attention</h2><p class="lede">Check the post and its saved versions before restoring anything. Mark an alert reviewed once the issue is resolved.</p>' . $setup . ($rows ?: '<p>No open issues.</p>') . '</section>';
}

function stf_versions_page(string $kind, string $slug, ?string $notice = null, bool $isError = false): void {
    stf_require_admin();
    if (!in_array($kind, ['news', 'events'], true) || !preg_match('/^[a-z0-9-]+$/', $slug)) { http_response_code(404); exit('Post not found.'); }
    $current = stf_entry($kind, $slug);
    if (!$current) { http_response_code(404); exit('Post not found.'); }
    $stmt = stf_db()->prepare('SELECT id,payload,saved_at,saved_by FROM entry_revisions WHERE kind = ? AND slug = ? ORDER BY id DESC LIMIT 50');
    $stmt->execute([$kind, $slug]);
    $rows = '';
    foreach ($stmt as $revision) {
        $item = stf_decrypt($revision['payload']);
        $id = (int)$revision['id'];
        $rows .= '<div class="row"><div><strong>' . stf_h($item['title'] ?? 'Untitled') . '</strong><p>' . stf_h(!empty($item['draft']) ? 'Draft' : 'Published') . ' · ' . stf_h($revision['saved_at']) . ' · saved by ' . stf_h($revision['saved_by']) . '</p></div><div class="actions"><a class="button secondary" href="/post-admin/?action=preview_revision&id=' . $id . '" target="_blank" rel="noopener">Review version</a><form method="post" action="/post-admin/"><input type="hidden" name="action" value="restore_revision"><input type="hidden" name="revision_id" value="' . $id . '">' . stf_csrf() . '<button class="button" type="submit">Restore this version</button></form></div></div>';
    }
    if ($rows === '') { $rows = '<p>No earlier saved versions yet.</p>'; }
    $message = $notice ? '<div class="notice' . ($isError ? ' error' : '') . '">' . stf_h($notice) . '</div>' : '';
    stf_layout('Saved versions', '<p class="pill">Administrator review</p><h1>Saved versions</h1><p class="lede" data-admin-content>' . stf_h($current['title']) . '</p><p class="lede">Review a version before restoring it. The current post is saved as another version, so you can reverse the decision.</p>' . $message . '<div class="actions"><a class="button secondary" href="/post-admin/?action=edit&kind=' . $kind . '&slug=' . rawurlencode($slug) . '">← Back to editor</a></div><section class="panel">' . $rows . '</section>');
}

function stf_dashboard(string $kind = 'news'): void {
    if (!in_array($kind, ['news', 'events'], true)) { http_response_code(404); exit('Content section not found.'); }
    $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
    $notice = $flash ? '<div class="notice">' . stf_h($flash) . '</div>' : '';
    $label = $kind === 'news' ? 'News & Insights' : 'Events';
    $rows = '';
    foreach (stf_entries($kind) as $item) {
        $draft = !empty($item['draft']);
        $edit = '/post-admin/?action=edit&kind=' . $kind . '&slug=' . rawurlencode($item['slug']);
        $preview = '/post-admin/?action=preview&kind=' . $kind . '&slug=' . rawurlencode($item['slug']);
        $copy = '/post-admin/?action=edit&kind=' . $kind . '&duplicate=' . rawurlencode($item['slug']);
        $record = '<p class="audit-line">Created by ' . stf_h($item['created_by'] ?? 'Imported') . ' · Published by ' . stf_h(($item['published_by'] ?? '') ?: ($draft ? '—' : 'Imported')) . ' · Last edited by ' . stf_h($item['updated_by'] ?? '—') . '</p>';
        $history = '';
        foreach (array_reverse($item['history'] ?? []) as $entry) {
            $history .= '<li>' . stf_h($entry['action'] ?? 'Saved') . ' by ' . stf_h($entry['by'] ?? '') . ' · ' . stf_h($entry['at'] ?? '') . '</li>';
        }
        if ($history !== '') { $record .= '<details class="audit-history"><summary>Activity record</summary><ol>' . $history . '</ol></details>'; }
        $view = $draft ? $preview : '/' . $kind . '/' . rawurlencode($item['slug']) . '.html';
        $thumbnail = $item['admin_feature'] ?? $item['cover_card'] ?? $item['cover'] ?? '';
        $image = $thumbnail ? '<img class="row-feature" src="' . stf_h(stf_admin_image_url($thumbnail)) . '" alt="Private Post Admin preview for ' . stf_h($item['title']) . '" loading="lazy">' : '<div class="row-feature row-feature-empty">No image</div>';
        $versionLink = ($_SESSION['role'] ?? '') === 'admin' ? '<a href="/post-admin/?action=versions&kind=' . $kind . '&slug=' . rawurlencode($item['slug']) . '">Saved versions</a>' : '';
        $rows .= '<div class="row"><div class="row-main">' . $image . '<div><span class="pill' . ($draft ? ' draft' : '') . '">' . ($draft ? 'Draft' : 'Published') . '</span><h3 data-admin-content>' . stf_h($item['title']) . '</h3><p data-admin-content>' . stf_h(stf_date($item['published_at'] ?? '')) . ' · ' . stf_h($item['summary'] ?? '') . '</p><details class="row-more"><summary>More actions &amp; activity</summary><a href="' . stf_h($copy) . '">Duplicate this post</a>' . $versionLink . $record . '</details></div></div><div class="actions"><a class="button secondary" href="' . stf_h($view) . '" target="_blank" rel="noopener">' . ($draft ? 'Preview draft' : 'View on website') . '</a><a class="button" href="' . stf_h($edit) . '">Edit</a></div></div>';
    }
    if ($rows === '') { $rows = '<p class="muted">No entries yet.</p>'; }
    $tabs = '<div class="admin-tabs" aria-label="Manage content"><a href="/post-admin/?kind=news"' . ($kind === 'news' ? ' class="active" aria-current="page"' : '') . '>News & Insights</a><a href="/post-admin/?kind=events"' . ($kind === 'events' ? ' class="active" aria-current="page"' : '') . '>Events</a></div>';
    stf_layout($label, '<p class="pill">STF Revenue Post Admin</p><h1>' . $label . '</h1><p class="lede">Choose a post to edit, or create a new one. Write it, preview it, then publish when it is ready.</p>' . $notice . stf_admin_alerts_content() . $tabs . '<div class="actions"><a class="button" href="/post-admin/?action=new_post">+ New post</a></div><section class="panel"><h2>' . ($kind === 'news' ? 'Stories' : 'Event entries') . '</h2>' . $rows . '</section>');
}

function stf_input(string $label, string $name, string $value = '', string $type = 'text', string $help = '', bool $required = false): string {
    return '<label class="field">' . stf_h($label) . '<input type="' . stf_h($type) . '" name="' . stf_h($name) . '" value="' . stf_h($value) . '"' . ($required ? ' required' : '') . '>' . ($help ? '<small>' . stf_h($help) . '</small>' : '') . '</label>';
}

function stf_editor_blocks(array $item): array {
    if (isset($item['blocks']) && is_array($item['blocks'])) { return $item['blocks']; }
    $blocks = [];
    if (!empty($item['body'])) { $blocks[] = ['type' => 'text', 'text' => $item['body']]; }
    if (!empty($item['gallery'])) { $blocks[] = ['type' => 'gallery', 'images' => $item['gallery'], 'columns' => 2]; }
    return $blocks ?: [['type' => 'text', 'text' => '']];
}

function stf_block_editor(array $block, string $id): string {
    $type = $block['type'] ?? 'text';
    $names = ['text' => 'Text', 'image' => 'Image', 'gallery' => 'Gallery', 'details' => 'Details', 'button' => 'Button'];
    if (!isset($names[$type])) { return ''; }
    $base = 'blocks[' . $id . ']';
    $html = '<section class="editor-block" data-block-id="' . stf_h($id) . '"><div class="block-heading"><strong>' . $names[$type] . '</strong><div><button type="button" data-move="up" aria-label="Move block up">↑</button><button type="button" data-move="down" aria-label="Move block down">↓</button><button type="button" data-remove-block aria-label="Remove block">Remove</button></div></div><input type="hidden" name="' . $base . '[type]" value="' . $type . '">';
    if ($type === 'text') {
        $html .= '<label class="field">Text and headings<textarea class="body" name="' . $base . '[text]">' . stf_h($block['text'] ?? '') . '</textarea><small>Use ## for headings, - for lists, **bold**, and [text](https://example.com) for links.</small></label>';
    } elseif ($type === 'image') {
        if (!empty($block['path'])) { $html .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($block['path'])) . '" alt=""><span class="muted">Current image</span></div>'; }
        $html .= '<input type="hidden" name="' . $base . '[path]" value="' . stf_h($block['path'] ?? '') . '">';
        $html .= '<label class="field">Upload or replace image<input type="file" name="block_image[' . $id . ']" accept="image/jpeg,image/png,image/webp"></label>' .
            stf_input('Image description', $base . '[alt]', $block['alt'] ?? '', 'text', 'Describe the image for accessibility.') .
            stf_input('Caption', $base . '[caption]', $block['caption'] ?? '');
        $html .= '<label class="field">Display width<select name="' . $base . '[size]">';
        foreach (['small' => 'Small · 45%', 'medium' => 'Medium · 70%', 'full' => 'Full article width'] as $value => $label) {
            $html .= '<option value="' . $value . '"' . (($block['size'] ?? 'full') === $value ? ' selected' : '') . '>' . $label . '</option>';
        }
        $html .= '</select></label>';
        $html .= '<label class="field">Alignment<select name="' . $base . '[align]">';
        foreach (['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'] as $value => $label) {
            $html .= '<option value="' . $value . '"' . (($block['align'] ?? 'center') === $value ? ' selected' : '') . '>' . $label . '</option>';
        }
        $html .= '</select></label>';
    } elseif ($type === 'gallery') {
        $html .= '<label class="field">Gallery columns<select name="' . $base . '[columns]"><option value="2"' . ((int)($block['columns'] ?? 2) === 2 ? ' selected' : '') . '>2 columns</option><option value="3"' . ((int)($block['columns'] ?? 2) === 3 ? ' selected' : '') . '>3 columns</option></select></label>';
        foreach ($block['images'] ?? [] as $i => $photo) {
            $photoBase = $base . '[images][' . $i . ']';
            $html .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($photo['path'] ?? '')) . '" alt=""><div class="photo-fields"><input type="hidden" name="' . $photoBase . '[path]" value="' . stf_h($photo['path'] ?? '') . '">' .
                stf_input('Image description', $photoBase . '[alt]', $photo['alt'] ?? '') . stf_input('Caption', $photoBase . '[caption]', $photo['caption'] ?? '') .
                '<label><input type="checkbox" name="' . $photoBase . '[remove]" value="1"> Remove this image</label></div></div>';
        }
        $html .= '<label class="field">Add gallery images<input type="file" name="block_gallery[' . $id . '][]" accept="image/jpeg,image/png,image/webp" multiple><small>Up to 20 images. Add descriptions and captions after saving.</small></label>';
    } elseif ($type === 'details') {
        $lines = isset($block['lines']) ? (string)$block['lines'] : implode("\n", array_map(fn($row) => ($row['label'] ?? '') . ' | ' . ($row['value'] ?? ''), $block['rows'] ?? []));
        $html .= stf_input('Section title', $base . '[title]', $block['title'] ?? 'Details') .
            '<label class="field">Detail rows<textarea name="' . $base . '[lines]" rows="5" placeholder="Venue | Kuala Lumpur&#10;Location | Malaysia">' . stf_h($lines) . '</textarea><small>One row per line, formatted as Label | Value. All values display as text.</small></label>';
    } elseif ($type === 'button') {
        $html .= stf_input('Button text', $base . '[label]', $block['label'] ?? '', 'text', 'For example, Chat on WhatsApp or Register now.') .
            stf_input('Button link', $base . '[url]', $block['url'] ?? '', 'url', 'Paste a full https://wa.me/… or other website link.') .
            '<label class="field">Appearance<select name="' . $base . '[style]"><option value="solid"' . (($block['style'] ?? 'solid') === 'solid' ? ' selected' : '') . '>Filled red</option><option value="outline"' . (($block['style'] ?? 'solid') === 'outline' ? ' selected' : '') . '>Outline</option></select></label>';
        $html .= '<label class="field">Icon<select name="' . $base . '[icon]">';
        foreach (['none' => 'No icon', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'calendar' => 'Calendar', 'email' => 'Email', 'link' => 'Link'] as $value => $label) {
            $html .= '<option value="' . $value . '"' . (($block['icon'] ?? 'link') === $value ? ' selected' : '') . '>' . $label . '</option>';
        }
        $html .= '</select></label>' . stf_input('WhatsApp message', $base . '[message]', $block['message'] ?? '', 'text', 'Optional. A WhatsApp button uses the post title when this is empty.') .
            stf_input('Disable button after', $base . '[expires_at]', $block['expires_at'] ?? '', 'datetime-local', 'Malaysia time (UTC+8). Leave blank to keep the button active.');
    }
    return $html . '</section>';
}

function stf_edit_page(string $kind, string $slug = '', ?string $error = null): void {
    if (!in_array($kind, ['news', 'events'], true) || $slug && !preg_match('/^[a-z0-9-]+$/', $slug)) { http_response_code(404); exit; }
    $duplicate = !$slug ? (string)($_GET['duplicate'] ?? $_POST['duplicate'] ?? '') : '';
    if ($duplicate !== '' && !preg_match('/^[a-z0-9-]+$/', $duplicate)) { http_response_code(404); exit; }
    $item = $slug ? stf_entry($kind, $slug) : ($duplicate ? stf_entry($kind, $duplicate) : null);
    if ($slug && !$item) { http_response_code(404); exit; }
    if ($duplicate && !$item) { http_response_code(404); exit; }
    if ($duplicate && $item) { $item['title'] = 'Copy of ' . $item['title']; $item['published_at'] = date('Y-m-d'); $item['draft'] = true; }
    $item ??= ['published_at' => date('Y-m-d'), 'draft' => true];
    if ($error && $_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach (['title', 'summary', 'published_at', 'category', 'category_input', 'cover_alt', 'cover_layout', 'source_url', 'start_date', 'end_date', 'time', 'venue', 'city', 'registration_url'] as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) { $item[$field] = $_POST[$field]; }
        }
        if (isset($_POST['categories']) && is_array($_POST['categories'])) { $item['categories'] = $_POST['categories']; }
        if (isset($_POST['blocks']) && is_array($_POST['blocks'])) { $item['blocks'] = array_values(array_filter($_POST['blocks'], 'is_array')); }
        $item['show_cover'] = !empty($_POST['show_cover']);
        $item['show_event_info'] = !empty($_POST['show_event_info']);
        $item['draft'] = ($_POST['status'] ?? 'draft') !== 'published';
    }
    $notice = $error ? '<div class="notice error">' . stf_h($error) . ' Review the fields below. Select image files again before saving.</div>' : '';
    $title = $kind === 'news' ? 'story' : 'event';
    $form = '<form id="post-editor-form" method="post" action="/post-admin/" enctype="multipart/form-data"><input type="hidden" name="action" value="save"><input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="slug" value="' . stf_h($slug) . '"><input type="hidden" name="duplicate" value="' . stf_h($duplicate) . '">' . stf_csrf();
    $form .= '<div class="editor-steps" aria-label="Posting steps"><span><b>1</b> Details</span><span><b>2</b> Images</span><span><b>3</b> Write</span><span><b>4</b> Preview &amp; publish</span></div>';
    $form .= '<div class="panel"><p class="step-label">Step 1 · Post details</p><h2>What is this about?</h2>' . stf_input('Title', 'title', $item['title'] ?? '', 'text', 'A clear headline that works on archive cards and search results.', true);
    $form .= '<label class="field">Short summary<textarea name="summary" rows="3" required>' . stf_h($item['summary'] ?? '') . '</textarea><small>One or two sentences. This also becomes the search description.</small></label>';
    $form .= '<div class="form-grid">' . stf_input('Publication date', 'published_at', $item['published_at'] ?? '', 'date', '', true);
    $form .= '</div>';
    if ($kind === 'news') {
        $form .= '<div class="category-field"><strong>Categories</strong><div class="category-editor" id="category-editor">';
        foreach (stf_categories($item) as $name) {
            $form .= '<span class="category-chip"><span data-admin-content>' . stf_h($name) . '</span><input type="hidden" name="categories[]" value="' . stf_h($name) . '"><button type="button" aria-label="Remove ' . stf_h($name) . '" data-remove-category>×</button></span>';
        }
        $form .= '<input id="category-input" name="category_input" maxlength="40" placeholder="Type a category, then press Enter" value="' . stf_h($item['category_input'] ?? '') . '"></div><small>Press Enter to add the next category. Up to eight categories.</small></div>';
    }
    if ($kind === 'events') {
        $form .= '<div class="form-grid">' . stf_input('Event start', 'start_date', $item['start_date'] ?? '', 'date', 'Leave blank when the original announcement does not provide a date.') . stf_input('Event end', 'end_date', $item['end_date'] ?? '', 'date') .
            stf_input('Local time', 'time', $item['time'] ?? '', 'text', 'For example, 10:00–18:00') . stf_input('Venue', 'venue', $item['venue'] ?? '') . stf_input('City / country', 'city', $item['city'] ?? '') . stf_input('Registration link', 'registration_url', $item['registration_url'] ?? '', 'url') . '</div>';
        $form .= '<label class="field checkbox-field"><input type="checkbox" name="show_event_info" value="1"' . (!array_key_exists('show_event_info', $item) || $item['show_event_info'] ? ' checked' : '') . '> Show standard event details below the cover</label>';
    }
    $form .= '</div><div class="panel"><p class="step-label">Step 2 · Images</p><h2>Featured image</h2><p class="panel-intro">This thumbnail appears only in Post Admin so staff can recognise the story. Visitors cannot see this file.</p>';
    if (!empty($item['admin_feature'])) {
        $form .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($item['admin_feature'])) . '" alt=""><span class="muted">Current private featured image</span></div>';
        $form .= '<label class="field checkbox-field"><input type="checkbox" name="remove_admin_feature" value="1"> Remove private featured image</label>';
    }
    $form .= '<label class="field">Upload private featured image<input type="file" name="admin_feature_file" accept="image/jpeg,image/png,image/webp"><small>Optional. Automatically resized to 1200 × 750 px WebP. Stored privately and shown only to signed-in Post Admin users.</small></label>';
    $form .= '<details class="editor-options public-cover-options"' . (!empty($item['cover']) ? ' open' : '') . '><summary>Public story cover (optional)</summary><p class="panel-intro">This separate photo appears on the public News &amp; Events card and article. Leave it empty when you do not want a public image.</p>';
    if (!empty($item['cover'])) {
        $form .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($item['cover'])) . '" alt=""><span class="muted">Current public story cover</span></div>';
        $form .= '<label class="field checkbox-field"><input type="checkbox" name="remove_public_cover" value="1"> Remove public cover from the card and article</label>';
    }
    $form .= '<label class="field">Cover photo<input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp"><small>Upload a high quality image. The archive cover is always 1200 × 750 px (16:10); the full image remains available in the article. JPEG, PNG or WebP, up to 8 MB.</small></label>' .
        stf_input('Cover photo description', 'cover_alt', $item['cover_alt'] ?? '', 'text', 'Describe the visible photo for accessibility.');
    $form .= '<div class="cover-crop-editor" data-cover-crop data-source="' . stf_h(!empty($item['cover']) ? stf_admin_image_url($item['cover']) : '') . '"><div class="crop-stage"><canvas width="1200" height="750" aria-label="Cover crop preview"></canvas><span class="crop-placeholder">Choose a cover photo to position it here</span></div><div class="crop-controls"><label>Zoom <input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom></label><span>Drag the image to position it in the 1200 × 750 px frame.</span></div><input type="file" name="cover_crop_file" accept="image/webp" hidden data-cover-crop-file></div>';
    $currentLayout = $item['cover_layout'] ?? 'auto';
    $form .= '<details class="editor-options"><summary>More cover options</summary><label class="field">Cover presentation<select name="cover_layout">';
    foreach (['auto' => 'Automatic from photo shape', 'wide' => 'Wide photo', 'square' => 'Square artwork', 'poster' => 'Portrait poster'] as $value => $label) {
        $form .= '<option value="' . $value . '"' . ($currentLayout === $value ? ' selected' : '') . '>' . $label . '</option>';
    }
    $form .= '</select><small>Portrait posters stay fully visible, with event details below. Click any published image to enlarge it in a lightbox.</small></label>';
    $form .= '<label class="field checkbox-field"><input type="checkbox" name="show_cover" value="1"' . (!array_key_exists('show_cover', $item) || $item['show_cover'] ? ' checked' : '') . '> Show public cover image at the top of the post</label></details></details></div>';
    $form .= '<div class="panel editor-content"><p class="step-label">Step 3 · Article</p><h2>Write your post</h2><p class="panel-intro">Start with the text below. A few short paragraphs are enough. Add photos, a gallery or a button only when you need them.</p><div id="editor-blocks"' . (count(stf_editor_blocks($item)) > 1 ? ' class="expanded"' : '') . '>';
    foreach (stf_editor_blocks($item) as $i => $block) { $form .= stf_block_editor($block, 'b' . $i); }
    $form .= '</div><button class="editor-expand" type="button" id="editor-expand" aria-expanded="' . (count(stf_editor_blocks($item)) > 1 ? 'true' : 'false') . '">' . (count(stf_editor_blocks($item)) > 1 ? 'Hide additional content tools' : '+ Add photos, gallery, details or buttons') . '</button><div class="block-add" aria-label="Add content block">';
    foreach (['text' => '+ Text', 'image' => '+ Image', 'gallery' => '+ Gallery', 'details' => '+ Details', 'button' => '+ Button'] as $type => $label) {
        $form .= '<button class="button secondary" type="button" data-add-block="' . $type . '">' . $label . '</button>';
    }
    $form .= '</div><small class="muted">Images are optional. Each image opens in a lightbox; buttons can link to WhatsApp or any full https URL.</small></div>';
    $form .= '<details class="panel editor-options"><summary>Source link (optional)</summary>' . stf_input('Original source link', 'source_url', $item['source_url'] ?? '', 'url', 'Optional link to the original announcement.') . '</details>';
    foreach (['text', 'image', 'gallery', 'details', 'button'] as $type) {
        $form .= '<template id="block-template-' . $type . '">' . stf_block_editor(['type' => $type], '__ID__') . '</template>';
    }
    $isDraft = !empty($item['draft']);
    $form .= '<div class="panel publish-panel"><p class="step-label">Step 4 · Finish</p><h2>Preview and publish</h2><p class="panel-intro">Preview opens in a new tab. Save draft keeps the post private. Publish makes it visible on the PHP website.</p><div class="publish-actions"><button class="button secondary" type="submit" formaction="/post-admin/?action=preview_form" formtarget="_blank">Preview page ↗</button><button class="button secondary" type="submit" name="status" value="draft">' . ($isDraft ? 'Save draft' : 'Move to draft') . '</button><button class="button" type="submit" name="status" value="published">' . ($isDraft ? 'Publish post' : 'Save published changes') . ' →</button></div></div><button class="floating-preview" type="submit" formaction="/post-admin/?action=preview_form" formtarget="_blank" title="Preview current changes without publishing">Preview ↗</button></form>';
    $preview = '<button class="button secondary preview-top" form="post-editor-form" type="submit" formaction="/post-admin/?action=preview_form" formtarget="_blank">Preview current changes ↗</button>';
    if ($slug) { $preview .= '<a class="button secondary" href="/post-admin/?action=preview&kind=' . $kind . '&slug=' . rawurlencode($slug) . '" target="_blank" rel="noopener">View saved version ↗</a>'; }
    stf_layout(ucfirst($title), '<p class="pill">' . ($slug ? 'Edit' : ($duplicate ? 'Duplicate' : 'New')) . ' ' . $title . '</p><h1>' . ($slug ? 'Edit ' : 'Create a ') . $title . '</h1><p class="lede">Fill in the details, write your post, then preview it before publishing.</p>' . $notice . '<div class="actions">' . $preview . '<a class="button secondary" href="/post-admin/?kind=' . $kind . '">← ' . ($kind === 'news' ? 'News' : 'Events') . '</a></div>' . $form);
}

function stf_cleanup_preview_uploads(): void {
    foreach ($_SESSION['preview_uploads'] ?? [] as $name) {
        if (stf_private_image_name((string)$name) === $name) { @unlink(STF_PRIVATE . '/uploads/' . $name . '.enc'); }
    }
    unset($_SESSION['preview_uploads']);
}

function stf_preview_response(array $item, string $kind, string $slug, bool $unsaved = false): void {
    $item['kind'] = $kind; $item['slug'] = $slug;
    $related = array_values(array_filter(stf_entries($kind, true), fn($x) => $x['slug'] !== $slug));
    $page = stf_detail($item, $related, true);
    if ($unsaved) { $page = str_replace('Private preview · Visible to signed-in staff only', 'Unsaved preview · Nothing has been published', $page); }
    $page = preg_replace('/<!-- TRACKING_START -->.*?<!-- TRACKING_END -->/s', '', $page);
    $page = preg_replace('/<noscript><iframe.*?<\/iframe><\/noscript>/s', '', $page);
    header('Content-Type: text/html; charset=utf-8');
    echo $page;
}

function run_admin(): void {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (!is_file(STF_PRIVATE . '/content.sqlite') || !is_file(STF_PRIVATE . '/key.bin')) {
        http_response_code(503); exit('Admin is not initialized. Run php private/setup.php on the server.');
    }
    stf_user_schema();
    stf_start_session();
    $action = (string)((($_GET['action'] ?? '') === 'preview_form') ? 'preview_form' : ($_POST['action'] ?? $_GET['action'] ?? 'dashboard'));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        stf_check_csrf();
        if ($action === 'login') {
            if (stf_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
                header('Location: /post-admin/' . (!empty($_SESSION['must_change_password']) ? '?action=password' : ''), true, 303); exit;
            }
            stf_login_page('Sign-in failed. Check your details or wait 15 minutes after repeated attempts.'); return;
        }
        if (empty($_SESSION['user'])) { header('Location: /post-admin/', true, 303); exit; }
        if ($action === 'logout') {
            stf_cleanup_preview_uploads();
            $_SESSION = []; session_destroy();
            setcookie('STFADMIN', '', ['expires' => time() - 3600, 'path' => '/post-admin', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']);
            header('Location: /post-admin/', true, 303); exit;
        }
        if ($action === 'change_password') {
            try {
                stf_change_password();
                $_SESSION['flash'] = 'Password updated.';
                header('Location: /post-admin/?action=profile', true, 303); exit;
            } catch (Throwable $error) {
                if (!empty($_SESSION['must_change_password'])) { stf_password_page($error->getMessage()); }
                else { stf_profile_page($error->getMessage()); }
                return;
            }
        }
        if (!empty($_SESSION['must_change_password'])) { header('Location: /post-admin/?action=password', true, 303); exit; }
        if ($action === 'update_profile_email') {
            try {
                $_SESSION['flash'] = stf_update_profile_email();
                header('Location: /post-admin/?action=profile', true, 303); exit;
            } catch (Throwable $error) { stf_profile_page($error->getMessage()); return; }
        }
        if (in_array($action, ['add_user', 'approve_user', 'suspend_user', 'set_role', 'set_user_email', 'resend_user_email', 'reset_user_password'], true)) {
            try {
                $_SESSION['flash'] = stf_user_action($action);
                header('Location: /post-admin/?action=profile', true, 303); exit;
            } catch (Throwable $error) { stf_profile_page($error->getMessage()); return; }
        }
        if ($action === 'review_alert') {
            stf_require_admin();
            $id = filter_var($_POST['alert_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) { http_response_code(400); exit('Invalid alert.'); }
            stf_db()->prepare("UPDATE admin_alerts SET reviewed_at = ?, reviewed_by = ? WHERE id = ? AND reviewed_at = ''")
                ->execute([gmdate('c'), (string)$_SESSION['user'], $id]);
            stf_user_audit('Reviewed administrator alert', (string)$id);
            header('Location: /post-admin/#admin-alerts', true, 303); exit;
        }
        if ($action === 'restore_revision') {
            stf_require_admin();
            $id = filter_var($_POST['revision_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) { http_response_code(400); exit('Invalid saved version.'); }
            $revision = stf_revision($id);
            if (!$revision) { http_response_code(404); exit('Saved version not found.'); }
            try {
                $_SESSION['flash'] = stf_restore_revision($id);
                header('Location: /post-admin/?action=versions&kind=' . $revision['kind'] . '&slug=' . rawurlencode($revision['slug']), true, 303); exit;
            } catch (Throwable $error) {
                stf_versions_page($revision['kind'], $revision['slug'], $error->getMessage(), true); return;
            }
        }
        if ($action === 'save') {
            try {
                [$kind, $slug] = stf_save_form();
                stf_cleanup_preview_uploads();
                $_SESSION['flash'] = 'Saved successfully. Preview the page or continue editing.';
                header('Location: /post-admin/?action=edit&kind=' . $kind . '&slug=' . rawurlencode($slug), true, 303); exit;
            } catch (Throwable $error) {
                $message = $error instanceof InvalidArgumentException ? $error->getMessage() : 'The post could not be saved or published. An administrator has been notified.';
                stf_edit_page((string)($_POST['kind'] ?? 'news'), (string)($_POST['slug'] ?? ''), $message); return;
            }
        }
        if ($action === 'preview_form') {
            stf_cleanup_preview_uploads();
            $uploadOffset = count($GLOBALS['stf_request_uploads'] ?? []);
            try {
                [$kind, $slug, $item] = stf_save_form(false);
            } catch (Throwable $error) {
                if (!($error instanceof InvalidArgumentException)) { stf_admin_alert('Post preview failed', $error->getMessage()); }
                $message = $error instanceof InvalidArgumentException ? $error->getMessage() : 'The preview could not be prepared. An administrator has been notified.';
                stf_edit_page((string)($_POST['kind'] ?? 'news'), (string)($_POST['slug'] ?? ''), $message); return;
            }
            $_SESSION['preview_uploads'] = array_slice($GLOBALS['stf_request_uploads'] ?? [], $uploadOffset);
            stf_preview_response($item, $kind, $slug, true); return;
        }
        http_response_code(400); exit('Unknown action.');
    }
    if (empty($_SESSION['user'])) { stf_login_page(); return; }
    if (!empty($_SESSION['must_change_password']) && $action !== 'password') { header('Location: /post-admin/?action=password', true, 303); exit; }
    if ($action === 'password') {
        if (!empty($_SESSION['must_change_password'])) { stf_password_page(); }
        else { header('Location: /post-admin/?action=profile#password', true, 303); }
        return;
    }
    if ($action === 'settings') {
        stf_require_admin();
        header('Location: /post-admin/?action=profile#users', true, 303); return;
    }
    if ($action === 'profile') { stf_profile_page(); return; }
    if ($action === 'versions') {
        $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
        stf_versions_page((string)($_GET['kind'] ?? ''), (string)($_GET['slug'] ?? ''), $flash); return;
    }
    if ($action === 'preview_revision') {
        stf_require_admin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $revision = $id ? stf_revision($id) : null;
        if (!$revision) { http_response_code(404); exit('Saved version not found.'); }
        stf_preview_response(stf_decrypt($revision['payload']), $revision['kind'], $revision['slug']); return;
    }
    if ($action === 'new_post') { stf_new_post_page(); return; }
    if ($action === 'edit') { stf_edit_page((string)($_GET['kind'] ?? 'news'), (string)($_GET['slug'] ?? '')); return; }
    if ($action === 'preview') {
        $kind = (string)($_GET['kind'] ?? ''); $slug = (string)($_GET['slug'] ?? '');
        if (!in_array($kind, ['news', 'events'], true) || !preg_match('/^[a-z0-9-]+$/', $slug) || !($item = stf_entry($kind, $slug))) {
            http_response_code(404); exit('Entry not found.');
        }
        stf_preview_response($item, $kind, $slug); return;
    }
    if ($action === 'image') {
        $name = (string)($_GET['name'] ?? '');
        if (stf_private_image_name($name) !== $name) { http_response_code(404); exit; }
        $encrypted = @file_get_contents(STF_PRIVATE . '/uploads/' . $name . '.enc');
        if ($encrypted === false) { http_response_code(404); exit; }
        header('Content-Type: image/webp');
        echo stf_decrypt_bytes($encrypted); return;
    }
    stf_dashboard((string)($_GET['kind'] ?? 'news'));
}
