<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/app.php';

foreach (['pdo_sqlite', 'sodium', 'gd', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) { fwrite(STDERR, "PHP extension required: $extension\n"); exit(1); }
}
$username = $argv[1] ?? 'postadmin';
if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) { fwrite(STDERR, "Username must be 3–40 letters, numbers, _, . or -.\n"); exit(1); }
if (!is_file(STF_PRIVATE . '/key.bin')) {
    file_put_contents(STF_PRIVATE . '/key.bin', random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
    chmod(STF_PRIVATE . '/key.bin', 0600);
}
chmod(STF_PRIVATE, 0700);
@mkdir(STF_PRIVATE . '/sessions', 0700, true);
chmod(STF_PRIVATE . '/sessions', 0700);
@mkdir(STF_PRIVATE . '/uploads', 0700, true);
chmod(STF_PRIVATE . '/uploads', 0700);
$db = stf_db();
$db->exec('CREATE TABLE IF NOT EXISTS users (username TEXT PRIMARY KEY, password_hash TEXT NOT NULL)');
$db->exec('CREATE TABLE IF NOT EXISTS entries (kind TEXT NOT NULL, slug TEXT NOT NULL, draft INTEGER NOT NULL, payload TEXT NOT NULL, updated_at TEXT NOT NULL, PRIMARY KEY(kind,slug))');
$db->exec('CREATE TABLE IF NOT EXISTS login_attempts (ip TEXT NOT NULL, attempted_at INTEGER NOT NULL)');
chmod(STF_PRIVATE . '/content.sqlite', 0600);

fwrite(STDOUT, "Set password for $username (minimum 12 characters): ");
if (function_exists('shell_exec')) { @shell_exec('stty -echo 2>/dev/null'); }
$password = rtrim((string)fgets(STDIN), "\r\n");
if (function_exists('shell_exec')) { @shell_exec('stty echo 2>/dev/null'); }
fwrite(STDOUT, "\n");
if (strlen($password) < 12) { fwrite(STDERR, "Password too short.\n"); exit(1); }
$algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
$hash = password_hash($password, $algorithm);
sodium_memzero($password);
$stmt = $db->prepare('INSERT INTO users(username,password_hash) VALUES(?,?) ON CONFLICT(username) DO UPDATE SET password_hash=excluded.password_hash');
$stmt->execute([$username, $hash]);

$count = (int)$db->query('SELECT COUNT(*) FROM entries')->fetchColumn();
if ($count === 0) {
    foreach (['news', 'events'] as $kind) {
        foreach (glob(STF_PRIVATE . '/import/' . $kind . '/*.json') ?: [] as $file) {
            $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            stf_save($kind, pathinfo($file, PATHINFO_FILENAME), $data);
        }
    }
}
stf_publish();
fwrite(STDOUT, "Post Admin ready. Serve public/ over HTTPS and open /post-admin/.\n");
