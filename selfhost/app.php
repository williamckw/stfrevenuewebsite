<?php
declare(strict_types=1);

const STF_PRIVATE = __DIR__;
const STF_PUBLIC = __DIR__ . '/../public';
const STF_BASE = 'https://stfrevenue.com.my/';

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
    }
    return $db;
}

function stf_key(): string {
    $key = file_get_contents(STF_PRIVATE . '/key.bin');
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('Private encryption key is missing. Run setup.php.');
    }
    return $key;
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
    return $name ? '/admin/?action=image&name=' . rawurlencode($name) : '/' . stf_image($path);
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
        fn($m) => '<a href="' . $m[2] . '" rel="noopener noreferrer">' . $m[1] . '</a>', $text);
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

function stf_card(array $item, int $depth = 0): string {
    $kind = $item['kind']; $url = str_repeat('../', $depth) . $kind . '/' . $item['slug'] . '.html';
    $label = $kind === 'events' ? 'EVENT' : ($item['category'] ?? 'NEWS');
    $action = $kind === 'events' ? 'View event' : 'Read story';
    return '<a class="archive-card cms-card" data-content-type="' . $kind . '" data-date="' . stf_h($item['published_at']) . '" href="' . stf_h($url) . '"><img src="' . stf_h(stf_image($item['cover'] ?? '', $depth)) . '" alt="' . stf_h($item['cover_alt'] ?? '') . '" loading="lazy"><div><span>' . stf_h($label) . '</span><h3>' . stf_h($item['title']) . '</h3><p>' . stf_h($item['summary']) . '</p><small>' . stf_h(stf_date($item['published_at'])) . '</small><b>' . $action . ' ↗</b></div></a>';
}

function stf_write(string $path, string $contents): void {
    $temp = $path . '.tmp.' . bin2hex(random_bytes(6));
    if (file_put_contents($temp, $contents, LOCK_EX) === false || !rename($temp, $path)) {
        @unlink($temp);
        throw new RuntimeException('Could not write published page: ' . $path);
    }
}

function stf_metadata(array $item): string {
    $kind = $item['kind'];
    $title = $item['title'] . ' | STF Revenue';
    $url = STF_BASE . $kind . '/' . $item['slug'] . '.html';
    $image = STF_BASE . stf_image($item['cover'] ?? '');
    $isEvent = $kind === 'events' && !empty($item['start_date']);
    $schema = [
        '@context' => 'https://schema.org', '@type' => $isEvent ? 'Event' : 'Article',
        $isEvent ? 'name' : 'headline' => $item['title'],
        'description' => $item['summary'], 'url' => $url, 'image' => $image,
    ];
    if ($isEvent) {
        $schema['startDate'] = $item['start_date'];
        if (!empty($item['end_date'])) { $schema['endDate'] = $item['end_date']; }
        if (!empty($item['venue']) || !empty($item['city'])) {
            $schema['location'] = ['@type' => 'Place', 'name' => $item['venue'] ?: $item['city'], 'address' => $item['city'] ?? ''];
        }
    } else {
        $schema['datePublished'] = $item['published_at'];
        $schema['publisher'] = ['@type' => 'Organization', 'name' => 'STF Revenue'];
    }
    return '<title>' . stf_h($title) . '</title><meta name="description" content="' . stf_h($item['summary']) . '">' .
        '<meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="' . stf_h($url) . '">' .
        '<link rel="icon" type="image/webp" href="assets/favicon-32.webp" sizes="32x32">' .
        '<meta property="og:type" content="article"><meta property="og:site_name" content="STF Revenue">' .
        '<meta property="og:title" content="' . stf_h($title) . '"><meta property="og:description" content="' . stf_h($item['summary']) . '">' .
        '<meta property="og:url" content="' . stf_h($url) . '"><meta property="og:image" content="' . stf_h($image) . '">' .
        '<meta name="twitter:card" content="summary_large_image"><script type="application/ld+json">' .
        json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) . '</script>';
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
    $facts = [];
    if ($kind === 'events' && !empty($item['start_date'])) {
        $dates = stf_date($item['start_date']);
        if (!empty($item['end_date']) && $item['end_date'] !== $item['start_date']) { $dates .= ' – ' . stf_date($item['end_date']); }
        $facts[] = $dates;
        foreach (['time', 'venue', 'city'] as $field) { if (!empty($item[$field])) { $facts[] = $item[$field]; } }
    } elseif ($kind === 'events') {
        $facts[] = 'Published ' . stf_date($item['published_at']);
    } else { $facts[] = stf_date($item['published_at']); }
    $factHtml = implode('', array_map(fn($x) => '<span>' . stf_h($x) . '</span>', $facts));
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
    } else { $detailRows[] = ['Published', stf_date($item['published_at'])]; }
    $detailsHtml = implode('', array_map(fn($row) => '<div><dt>' . stf_h($row[0]) . '</dt><dd>' . stf_h($row[1]) . '</dd></div>', $detailRows));
    $featureSide = $layout === 'poster'
        ? '<aside class="post-feature-details"><p class="post-kicker">' . ($kind === 'events' ? 'EVENT DETAILS' : 'STORY DETAILS') . '</p><h2>' . ($kind === 'events' ? 'At a glance' : 'From STF Revenue') . '</h2><dl>' . $detailsHtml . '</dl><a href="../contact.html">Speak with our team <span aria-hidden="true">↗</span></a></aside>'
        : '';
    $category = $kind === 'events' ? 'EVENTS' : strtoupper($item['category'] ?? 'NEWS');
    $gallery = '';
    foreach ($item['gallery'] ?? [] as $photo) {
        $gallery .= '<figure><img src="' . stf_h(stf_image($photo['path'] ?? '', 1)) . '" alt="' . stf_h($photo['alt'] ?? '') . '" loading="lazy">';
        if (!empty($photo['caption'])) { $gallery .= '<figcaption>' . stf_h($photo['caption']) . '</figcaption>'; }
        $gallery .= '</figure>';
    }
    $gallery = $gallery ? '<div class="post-gallery">' . $gallery . '</div>' : '';
    $actions = '';
    if ($url = stf_url($item['registration_url'] ?? '')) { $actions .= '<a class="btn solid" href="' . stf_h($url) . '" rel="noopener noreferrer">Event registration ↗</a>'; }
    if ($url = stf_url($item['source_url'] ?? '')) { $actions .= '<a class="post-source" href="' . stf_h($url) . '" rel="noopener noreferrer">View original announcement ↗</a>'; }
    $coverUrl = stf_h(stf_image($item['cover'] ?? '', 1));
    $coverImage = '<img src="' . $coverUrl . '" alt="' . stf_h($item['cover_alt'] ?? '') . '" decoding="async">';
    if ($layout === 'poster') {
        $coverImage = '<a href="' . $coverUrl . '" target="_blank" rel="noopener noreferrer" aria-label="Open full poster image">' . $coverImage . '</a>' .
            '<figcaption>Poster shown in full · <a href="' . $coverUrl . '" target="_blank" rel="noopener noreferrer">Open full-size image ↗</a></figcaption>';
    }
    $relatedHtml = implode('', array_map(fn($x) => stf_card($x, 1), array_slice($related, 0, 2)));
    $main = '<main id="main" class="post-main"><section class="post-hero"><div class="post-hero-wrap">' .
        '<a class="post-back" href="../updates.html?type=' . $kind . '">← News &amp; Events</a><div class="post-header-meta"><p class="post-kicker">' . stf_h($category) . '</p><span>Published ' . stf_h(stf_date($item['published_at'])) . '</span></div>' .
        '<h1>' . stf_h($item['title']) . '</h1><p class="post-deck">' . stf_h($item['summary']) . '</p>' . ($kind === 'events' && $layout !== 'poster' ? '<div class="post-facts">' . $factHtml . '</div>' : '') . '</div></section>' .
        '<div class="post-feature post-feature--' . $layout . '"><figure class="post-cover">' . $coverImage . '</figure>' . $featureSide . '</div>' .
        '<div class="post-reading"><div class="post-reading-label"><span>' . ($kind === 'events' ? 'EVENT OVERVIEW' : 'THE STORY') . '</span><span>STF REVENUE</span></div>' .
        '<article class="post-content">' . stf_markdown($item['body']) . $gallery . '<div class="post-actions">' . $actions . '</div></article></div>' .
        '<section class="inner-section tinted post-related"><div class="inner-wrap"><p class="eyebrow red">KEEP EXPLORING <span></span></p><h2>More from STF Revenue</h2>' .
        '<div class="archive-grid">' . $relatedHtml . '</div><a class="inner-link" href="../updates.html">All news &amp; events <span>→</span></a></div></section></main>';
    $start = strpos($source, '<main id="main">');
    $end = strpos($source, '</main>', $start);
    if ($start === false || $end === false) { throw new RuntimeException('Detail template has no main section.'); }
    $source = substr($source, 0, $start) . $main . substr($source, $end + strlen('</main>'));
    if ($preview) {
        $source = str_replace('<meta name="robots" content="index,follow,max-image-preview:large">', '<meta name="robots" content="noindex,nofollow">', $source);
        $source = str_replace('<main id="main" class="post-main">', '<main id="main" class="post-main"><div class="preview-banner">Private preview · Visible to signed-in staff only</div>', $source);
        $source = preg_replace_callback('/(src|href)="\.\.\/assets\/uploads\/(editor-[a-f0-9]{24}\.webp)"/',
            fn($m) => $m[1] . '="/admin/?action=image&amp;name=' . $m[2] . '"', $source);
    }
    return $source;
}

function stf_publish(): void {
    $lock = fopen(STF_PRIVATE . '/publish.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) { throw new RuntimeException('Could not lock publisher.'); }
    try {
        $all = array_merge(stf_entries('news', true), stf_entries('events', true));
        usort($all, fn($a, $b) => strcmp($b['published_at'], $a['published_at']));
        $neededImages = [];
        foreach ($all as $item) {
            foreach (array_merge([['path' => $item['cover'] ?? '']], $item['gallery'] ?? []) as $photo) {
                $name = stf_private_image_name($photo['path'] ?? '');
                if ($name) { $neededImages[$name] = true; }
            }
        }
        $publicUploads = STF_PUBLIC . '/assets/uploads';
        if (!is_dir($publicUploads)) { mkdir($publicUploads, 0755, true); }
        foreach (array_keys($neededImages) as $name) {
            $encrypted = file_get_contents(STF_PRIVATE . '/uploads/' . $name . '.enc');
            if ($encrypted === false) { throw new RuntimeException('Missing private image: ' . $name); }
            stf_write($publicUploads . '/' . $name, stf_decrypt_bytes($encrypted));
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
                stf_write($folder . '/' . $item['slug'] . '.html', stf_detail($item, $related));
            }
            stf_write(STF_PUBLIC . '/' . $kind . '.html', $archive);
            $keep = array_map(fn($x) => $x['slug'] . '.html', $items);
            foreach (glob($folder . '/*.html') ?: [] as $old) { if (!in_array(basename($old), $keep, true)) { unlink($old); } }
        }
        $hub = file_get_contents(STF_PRIVATE . '/templates/updates.html');
        if ($hub === false) { throw new RuntimeException('Updates template missing.'); }
        $cards = implode('', array_map('stf_card', $all));
        stf_write(STF_PUBLIC . '/updates.html', str_replace('<!-- CMS_ALL_POSTS -->', $cards, $hub));
        $xml = new DOMDocument();
        $xml->load(STF_PRIVATE . '/templates/sitemap.xml');
        $root = $xml->documentElement;
        foreach ($all as $item) {
            $url = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'url');
            $loc = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'loc', STF_BASE . $item['kind'] . '/' . $item['slug'] . '.html');
            $url->appendChild($loc); $root->appendChild($url);
        }
        stf_write(STF_PUBLIC . '/sitemap.xml', $xml->saveXML());
        foreach (glob($publicUploads . '/editor-*.webp') ?: [] as $path) {
            if (!isset($neededImages[basename($path)])) { unlink($path); }
        }
    } finally {
        flock($lock, LOCK_UN); fclose($lock);
    }
}

function stf_upload(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new InvalidArgumentException('Image upload failed or exceeds 8 MB.');
    }
    $info = getimagesize($file['tmp_name']);
    if (!$info || $info[0] > 6000 || $info[1] > 6000 || $info[0] < 1 || $info[1] < 1) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG or WebP image up to 6000 pixels wide.');
    }
    $image = match ($info[2]) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG => imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_WEBP => imagecreatefromwebp($file['tmp_name']),
        default => false,
    };
    if (!$image) { throw new InvalidArgumentException('Unsupported image format.'); }
    $scale = min(1, 2000 / max($info[0], $info[1]));
    $width = max(1, (int)round($info[0] * $scale));
    $height = max(1, (int)round($info[1] * $scale));
    $output = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($output, 255, 255, 255);
    imagefill($output, 0, 0, $white);
    imagecopyresampled($output, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
    $dir = STF_PRIVATE . '/uploads';
    if (!is_dir($dir)) { mkdir($dir, 0700, true); }
    $name = 'editor-' . bin2hex(random_bytes(12)) . '.webp';
    ob_start();
    if (!imagewebp($output, null, 84)) { ob_end_clean(); throw new RuntimeException('Could not encode uploaded image.'); }
    $bytes = ob_get_clean();
    if ($bytes === false) { throw new RuntimeException('Could not encode uploaded image.'); }
    $path = $dir . '/' . $name . '.enc';
    if (file_put_contents($path, stf_encrypt_bytes($bytes), LOCK_EX) === false) { throw new RuntimeException('Could not store uploaded image.'); }
    chmod($path, 0600);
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
    header('Referrer-Policy: same-origin');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') { header('Strict-Transport-Security: max-age=31536000'); }
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.save_path', STF_PRIVATE . '/sessions');
    session_name('STFADMIN');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/admin', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    if (!empty($_SESSION['user'])) {
        $now = time();
        if ($now - (int)($_SESSION['last_seen'] ?? 0) > 1800 || $now - (int)($_SESSION['login_at'] ?? 0) > 8 * 3600) {
            $_SESSION = []; session_regenerate_id(true);
        } else { $_SESSION['last_seen'] = $now; }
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
    $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $stmt->execute([$ip]);
    if ((int)$stmt->fetchColumn() >= 5) { return false; }
    $stmt = $db->prepare('SELECT password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($password, $hash)) {
        $db->prepare('INSERT INTO login_attempts(ip,attempted_at) VALUES(?,?)')->execute([$ip, time()]);
        return false;
    }
    $db->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
    session_regenerate_id(true);
    $_SESSION['user'] = $username;
    $_SESSION['login_at'] = $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return true;
}

function stf_field(string $key, int $max = 10000): string {
    if (isset($_POST[$key]) && !is_string($_POST[$key])) { throw new InvalidArgumentException("$key must be text."); }
    $value = trim((string)($_POST[$key] ?? ''));
    if (mb_strlen($value) > $max) { throw new InvalidArgumentException("$key is too long."); }
    return $value;
}

function stf_save_form(): array {
    $kind = stf_field('kind', 10);
    if (!in_array($kind, ['news', 'events'], true)) { throw new InvalidArgumentException('Invalid content type.'); }
    $original = stf_field('slug', 100);
    if ($original !== '' && !preg_match('/^[a-z0-9-]+$/', $original)) { throw new InvalidArgumentException('Invalid entry ID.'); }
    $existing = $original ? stf_entry($kind, $original) : null;
    if ($original && !$existing) { throw new InvalidArgumentException('Entry not found.'); }
    $data = $existing ?? [];
    foreach (['title' => 160, 'summary' => 350, 'published_at' => 10, 'category' => 70, 'cover_alt' => 180,
              'body' => 100000, 'source_url' => 1000, 'start_date' => 10, 'end_date' => 10, 'time' => 100,
              'venue' => 200, 'city' => 150, 'registration_url' => 1000] as $field => $max) {
        $data[$field] = stf_field($field, $max);
    }
    foreach (['title', 'summary', 'published_at', 'body'] as $required) {
        if ($data[$required] === '') { throw new InvalidArgumentException("Please complete $required."); }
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
    $cover = stf_upload($_FILES['cover_file'] ?? []);
    if ($cover) { $data['cover'] = $cover; }
    if (!empty($data['cover']) && $data['cover_alt'] === '') { throw new InvalidArgumentException('Add a description for the cover photo.'); }
    $layout = stf_field('cover_layout', 10);
    if (!in_array($layout, ['auto', 'wide', 'square', 'poster'], true)) { throw new InvalidArgumentException('Choose a valid cover presentation.'); }
    if ($layout === 'auto') {
        $info = $cover && is_uploaded_file($_FILES['cover_file']['tmp_name'] ?? '') ? getimagesize($_FILES['cover_file']['tmp_name']) : false;
        $ratio = $info ? $info[0] / $info[1] : 0;
        $layout = $info ? ($ratio < .9 ? 'poster' : ($ratio < 1.18 ? 'square' : 'wide')) : ($existing['cover_layout'] ?? 'wide');
    }
    $data['cover_layout'] = $layout;
    $gallery = [];
    foreach ($existing['gallery'] ?? [] as $i => $photo) {
        if (!empty($_POST['gallery_remove'][$i])) { continue; }
        $photo['alt'] = trim((string)($_POST['gallery_alt'][$i] ?? $photo['alt'] ?? ''));
        $photo['caption'] = trim((string)($_POST['gallery_caption'][$i] ?? $photo['caption'] ?? ''));
        if ($photo['alt'] === '') { throw new InvalidArgumentException('Every gallery photo needs a description.'); }
        $gallery[] = $photo;
    }
    $files = $_FILES['gallery_files'] ?? null;
    if ($files && is_array($files['name'])) {
        foreach ($files['name'] as $i => $name) {
            $file = ['name' => $name, 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $files['error'][$i]];
            $path = stf_upload($file);
            if ($path) {
                $alt = trim((string)pathinfo((string)$name, PATHINFO_FILENAME));
                $gallery[] = ['path' => $path, 'alt' => mb_substr($alt ?: 'Event photo', 0, 180), 'caption' => ''];
            }
        }
    }
    if (count($gallery) > 20) { throw new InvalidArgumentException('A gallery may contain up to 20 photos.'); }
    $data['gallery'] = $gallery;
    $data['draft'] = stf_field('status', 20) !== 'published';
    $slug = $original ?: stf_slug($data['title']);
    if (!$original && stf_entry($kind, $slug)) { $slug .= '-' . bin2hex(random_bytes(3)); }
    stf_save($kind, $slug, $data);
    stf_publish();
    return [$kind, $slug];
}

function stf_layout(string $title, string $body, bool $signedIn = true): void {
    $nav = $signedIn ? '<nav><a href="/admin/">Dashboard</a><a href="/admin/?action=edit&kind=news">New story</a><a href="/admin/?action=edit&kind=events">New event</a><a href="/updates.html" target="_blank" rel="noopener">View website ↗</a><form method="post" action="/admin/"><input type="hidden" name="action" value="logout">' . stf_csrf() . '<button class="text-button">Log out</button></form></nav>' : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . stf_h($title) . ' | STF Revenue Admin</title><style>
    :root{--red:#8f1228;--ink:#281b1e;--line:#e8d9d6;--bg:#faf6f3}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,-apple-system,Segoe UI,sans-serif}a{color:var(--red);text-decoration:none}a:hover{text-decoration:underline}header{background:#fff;border-bottom:1px solid var(--line);padding:18px clamp(20px,4vw,60px);display:flex;align-items:center;justify-content:space-between;gap:30px;flex-wrap:wrap}header img{width:145px;height:auto}nav{display:flex;align-items:center;gap:22px;flex-wrap:wrap;font-size:14px;font-weight:600}nav form{margin:0}.text-button{background:none;border:0;color:var(--red);font:inherit;cursor:pointer}main{max-width:1160px;margin:55px auto 100px;padding:0 24px}h1,h2{font-family:Georgia,serif;line-height:1.07;letter-spacing:-.025em}h1{font-size:clamp(43px,5vw,65px);margin:0 0 14px}h2{font-size:30px}.lede{color:#6e5b5f;max-width:700px;margin:0 0 36px}.panel{background:#fff;border:1px solid var(--line);border-radius:22px;padding:clamp(24px,3vw,42px);box-shadow:0 15px 35px #32141b0b;margin-bottom:25px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px}.row{display:grid;grid-template-columns:1fr auto;gap:20px;align-items:center;border-top:1px solid var(--line);padding:22px 0}.row h3{margin:0 0 5px;font:600 25px/1.18 Georgia,serif}.row p{margin:0;color:#6e5b5f;font-size:14px}.pill{display:inline-block;background:#f7e9e9;color:var(--red);border-radius:99px;padding:5px 11px;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}.pill.draft{background:#f1eeeb;color:#6e5b5f}.button{display:inline-block;border:0;background:var(--red);color:#fff;padding:12px 21px;border-radius:99px;font:600 14px system-ui;cursor:pointer;white-space:nowrap}.button:hover{background:#68101e;text-decoration:none}.button.secondary{background:#fff;color:var(--red);border:1px solid var(--red)}.actions{display:flex;gap:10px;flex-wrap:wrap;margin:25px 0}.admin-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 24px;padding:5px;background:#f4e9e6;border-radius:999px;width:max-content;max-width:100%}.admin-tabs a{padding:9px 19px;border-radius:999px;font-size:14px;font-weight:700;white-space:nowrap}.admin-tabs a.active{background:var(--red);color:#fff;box-shadow:0 5px 15px #5e112124}.field{display:block;margin-bottom:21px;font-size:14px;font-weight:700}.field input,.field textarea,.field select{display:block;margin-top:8px;width:100%;padding:13px 14px;border:1px solid #d6c6c3;border-radius:9px;background:#fffdfa;color:var(--ink);font:16px/1.5 system-ui}.field textarea{min-height:115px;resize:vertical}.field textarea.body{min-height:340px}.field small{display:block;color:#806d70;font-weight:400;margin-top:6px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 22px}.notice{padding:15px 18px;border-radius:10px;background:#f5e8dd;color:#6a342a;margin-bottom:24px}.notice.error{background:#ffe8e8;color:#8e1026}.photo{display:flex;gap:18px;align-items:center;padding:15px 0;border-top:1px solid var(--line)}.photo img{width:135px;height:90px;object-fit:cover;border-radius:8px}.photo-fields{flex:1}.muted{color:#74666a}.login{max-width:520px;margin:10vh auto}.login h1{font-size:50px}.preview-banner{position:sticky;top:0;z-index:50;background:#8f1228;color:#fff;text-align:center;padding:12px;font:700 14px system-ui}@media(max-width:700px){main{margin:35px auto 70px}.grid,.form-grid{grid-template-columns:1fr}.row{grid-template-columns:1fr}.photo{align-items:flex-start;flex-direction:column}.photo img{width:100%;height:180px}}
    </style></head><body><header><a href="/admin/"><img src="/assets/stf-logo.webp" alt="STF Revenue"></a>' . $nav . '</header><main>' . $body . '</main></body></html>';
}

function stf_login_page(?string $error = null): void {
    $message = $error ? '<div class="notice error">' . stf_h($error) . '</div>' : '';
    stf_layout('Sign in', '<div class="login"><p class="pill">Private editor</p><h1>Welcome back.</h1><p class="lede">Sign in to manage STF Revenue news and events.</p>' . $message .
        '<form class="panel" method="post" action="/admin/"><input type="hidden" name="action" value="login">' . stf_csrf() .
        '<label class="field">Username<input name="username" autocomplete="username" required></label><label class="field">Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button" type="submit">Sign in →</button></form></div>', false);
}

function stf_dashboard(string $kind = 'news'): void {
    if (!in_array($kind, ['news', 'events'], true)) { http_response_code(404); exit('Content section not found.'); }
    $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
    $notice = $flash ? '<div class="notice">' . stf_h($flash) . '</div>' : '';
    $label = $kind === 'news' ? 'News & Insights' : 'Events';
    $rows = '';
    foreach (stf_entries($kind) as $item) {
        $draft = !empty($item['draft']);
        $edit = '/admin/?action=edit&kind=' . $kind . '&slug=' . rawurlencode($item['slug']);
        $preview = '/admin/?action=preview&kind=' . $kind . '&slug=' . rawurlencode($item['slug']);
        $rows .= '<div class="row"><div><span class="pill' . ($draft ? ' draft' : '') . '">' . ($draft ? 'Draft' : 'Published') . '</span><h3>' . stf_h($item['title']) . '</h3><p>' . stf_h(stf_date($item['published_at'] ?? '')) . ' · ' . stf_h($item['summary'] ?? '') . '</p></div><div class="actions"><a class="button secondary" href="' . stf_h($preview) . '" target="_blank" rel="noopener">Preview</a><a class="button" href="' . stf_h($edit) . '">Edit</a></div></div>';
    }
    if ($rows === '') { $rows = '<p class="muted">No entries yet.</p>'; }
    $tabs = '<div class="admin-tabs" aria-label="Manage content"><a href="/admin/?kind=news"' . ($kind === 'news' ? ' class="active" aria-current="page"' : '') . '>News & Insights</a><a href="/admin/?kind=events"' . ($kind === 'events' ? ' class="active" aria-current="page"' : '') . '>Events</a></div>';
    $new = $kind === 'news' ? 'New story' : 'New event';
    stf_layout($label, '<p class="pill">STF Revenue content studio</p><h1>' . $label . '</h1><p class="lede">Manage ' . ($kind === 'news' ? 'stories and insights' : 'events') . ' here. Preview each page before publishing to the website.</p>' . $notice . $tabs . '<div class="actions"><a class="button" href="/admin/?action=edit&kind=' . $kind . '">+ ' . $new . '</a></div><section class="panel"><h2>' . ($kind === 'news' ? 'Stories' : 'Event entries') . '</h2>' . $rows . '</section>');
}

function stf_input(string $label, string $name, string $value = '', string $type = 'text', string $help = '', bool $required = false): string {
    return '<label class="field">' . stf_h($label) . '<input type="' . stf_h($type) . '" name="' . stf_h($name) . '" value="' . stf_h($value) . '"' . ($required ? ' required' : '') . '>' . ($help ? '<small>' . stf_h($help) . '</small>' : '') . '</label>';
}

function stf_edit_page(string $kind, string $slug = '', ?string $error = null): void {
    if (!in_array($kind, ['news', 'events'], true) || $slug && !preg_match('/^[a-z0-9-]+$/', $slug)) { http_response_code(404); exit; }
    $item = $slug ? stf_entry($kind, $slug) : null;
    if ($slug && !$item) { http_response_code(404); exit; }
    $item ??= ['published_at' => date('Y-m-d'), 'draft' => true];
    $notice = $error ? '<div class="notice error">' . stf_h($error) . '</div>' : '';
    $title = $kind === 'news' ? 'story' : 'event';
    $form = '<form method="post" action="/admin/" enctype="multipart/form-data"><input type="hidden" name="action" value="save"><input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="slug" value="' . stf_h($slug) . '">' . stf_csrf();
    $form .= '<div class="panel"><h2>The essentials</h2>' . stf_input('Title', 'title', $item['title'] ?? '', 'text', 'A clear headline that works on archive cards and search results.', true);
    $form .= '<label class="field">Short summary<textarea name="summary" rows="3" required>' . stf_h($item['summary'] ?? '') . '</textarea><small>One or two sentences. This also becomes the search description.</small></label>';
    $form .= '<div class="form-grid">' . stf_input('Publication date', 'published_at', $item['published_at'] ?? '', 'date', '', true);
    if ($kind === 'news') { $form .= stf_input('Category', 'category', $item['category'] ?? '', 'text', 'For example, Company news or MM2H guide.'); }
    $form .= '</div>';
    if ($kind === 'events') {
        $form .= '<div class="form-grid">' . stf_input('Event start', 'start_date', $item['start_date'] ?? '', 'date', 'Leave blank when the original announcement does not provide a date.') . stf_input('Event end', 'end_date', $item['end_date'] ?? '', 'date') .
            stf_input('Local time', 'time', $item['time'] ?? '', 'text', 'For example, 10:00–18:00') . stf_input('Venue', 'venue', $item['venue'] ?? '') . stf_input('City / country', 'city', $item['city'] ?? '') . stf_input('Registration link', 'registration_url', $item['registration_url'] ?? '', 'url') . '</div>';
    }
    $form .= '<label class="field">Body content<textarea class="body" name="body" required>' . stf_h($item['body'] ?? '') . '</textarea><small>Use blank lines for paragraphs, ## for headings, - for lists, **bold**, and [link text](https://example.com).</small></label></div>';
    $form .= '<div class="panel"><h2>Photos & links</h2>';
    if (!empty($item['cover'])) { $form .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($item['cover'])) . '" alt=""><span class="muted">Current cover photo</span></div>'; }
    $form .= '<label class="field">Cover photo<input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp"><small>JPEG, PNG or WebP; up to 8 MB. Images are converted to WebP.</small></label>' .
        stf_input('Cover photo description', 'cover_alt', $item['cover_alt'] ?? '', 'text', 'Describe the visible photo for accessibility.');
    $currentLayout = $item['cover_layout'] ?? 'auto';
    $form .= '<label class="field">Cover presentation<select name="cover_layout">';
    foreach (['auto' => 'Automatic from photo shape', 'wide' => 'Wide photo', 'square' => 'Square artwork', 'poster' => 'Portrait poster'] as $value => $label) {
        $form .= '<option value="' . $value . '"' . ($currentLayout === $value ? ' selected' : '') . '>' . $label . '</option>';
    }
    $form .= '</select><small>Portrait posters show the full artwork with event details beside it on large screens.</small></label>';
    foreach ($item['gallery'] ?? [] as $i => $photo) {
        $form .= '<div class="photo"><img src="' . stf_h(stf_admin_image_url($photo['path'] ?? '')) . '" alt=""><div class="photo-fields">' .
            stf_input('Photo description', 'gallery_alt[' . $i . ']', $photo['alt'] ?? '') .
            stf_input('Caption', 'gallery_caption[' . $i . ']', $photo['caption'] ?? '') .
            '<label><input type="checkbox" name="gallery_remove[' . $i . ']" value="1"> Remove this photo</label></div></div>';
    }
    $form .= '<label class="field">Add gallery photos<input type="file" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple><small>Up to 20 photos total. Save, then review each photo description and caption.</small></label>' .
        stf_input('Original source link', 'source_url', $item['source_url'] ?? '', 'url', 'Optional link to the original announcement.') . '</div>';
    $isDraft = !empty($item['draft']);
    $form .= '<div class="panel"><h2>Visibility</h2><label class="field">Status<select name="status"><option value="draft"' . ($isDraft ? ' selected' : '') . '>Draft — private preview only</option><option value="published"' . (!$isDraft ? ' selected' : '') . '>Published — show on website</option></select></label><button class="button" type="submit">Save ' . $title . ' →</button></div></form>';
    $preview = $slug ? '<a class="button secondary" href="/admin/?action=preview&kind=' . $kind . '&slug=' . rawurlencode($slug) . '" target="_blank" rel="noopener">Preview page ↗</a>' : '';
    stf_layout(ucfirst($title), '<p class="pill">' . ($slug ? 'Edit' : 'New') . ' ' . $title . '</p><h1>' . ($slug ? 'Edit ' : 'Create a ') . $title . '</h1><p class="lede">A consistent layout is applied automatically to the archive card and detail page.</p>' . $notice . '<div class="actions">' . $preview . '<a class="button secondary" href="/admin/?kind=' . $kind . '">← ' . ($kind === 'news' ? 'News' : 'Events') . '</a></div>' . $form);
}

function run_admin(): void {
    if (!is_file(STF_PRIVATE . '/content.sqlite') || !is_file(STF_PRIVATE . '/key.bin')) {
        http_response_code(503); exit('Admin is not initialized. Run php private/setup.php on the server.');
    }
    stf_start_session();
    $action = (string)($_POST['action'] ?? $_GET['action'] ?? 'dashboard');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        stf_check_csrf();
        if ($action === 'login') {
            if (stf_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
                header('Location: /admin/', true, 303); exit;
            }
            stf_login_page('Sign-in failed. Check your details or wait 15 minutes after repeated attempts.'); return;
        }
        if (empty($_SESSION['user'])) { header('Location: /admin/', true, 303); exit; }
        if ($action === 'logout') {
            $_SESSION = []; session_destroy();
            setcookie('STFADMIN', '', ['expires' => time() - 3600, 'path' => '/admin', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']);
            header('Location: /admin/', true, 303); exit;
        }
        if ($action === 'save') {
            try {
                [$kind, $slug] = stf_save_form();
                $_SESSION['flash'] = 'Saved successfully. Preview the page or continue editing.';
                header('Location: /admin/?action=edit&kind=' . $kind . '&slug=' . rawurlencode($slug), true, 303); exit;
            } catch (Throwable $error) {
                stf_edit_page((string)($_POST['kind'] ?? 'news'), (string)($_POST['slug'] ?? ''), $error->getMessage()); return;
            }
        }
        http_response_code(400); exit('Unknown action.');
    }
    if (empty($_SESSION['user'])) { stf_login_page(); return; }
    if ($action === 'edit') { stf_edit_page((string)($_GET['kind'] ?? 'news'), (string)($_GET['slug'] ?? '')); return; }
    if ($action === 'preview') {
        $kind = (string)($_GET['kind'] ?? ''); $slug = (string)($_GET['slug'] ?? '');
        if (!in_array($kind, ['news', 'events'], true) || !preg_match('/^[a-z0-9-]+$/', $slug) || !($item = stf_entry($kind, $slug))) {
            http_response_code(404); exit('Entry not found.');
        }
        $related = array_values(array_filter(stf_entries($kind, true), fn($x) => $x['slug'] !== $slug));
        $page = stf_detail($item, $related, true);
        $page = str_replace('<head>', '<head><base href="/">', $page);
        $previewPath = '/admin/?action=preview&amp;kind=' . $kind . '&amp;slug=' . $slug;
        $page = str_replace('href="#main"', 'href="' . $previewPath . '#main"', $page);
        $page = str_replace('href="#top"', 'href="' . $previewPath . '#top"', $page);
        $page = preg_replace('/<!-- TRACKING_START -->.*?<!-- TRACKING_END -->/s', '', $page);
        $page = preg_replace('/<noscript><iframe.*?<\/iframe><\/noscript>/s', '', $page);
        header('Content-Type: text/html; charset=utf-8'); echo $page; return;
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
