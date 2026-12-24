<?php
declare(strict_types=1);
if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/')) {
    header('Location: /post-admin/' . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 302);
    exit;
}
require dirname(__DIR__, 2) . '/private/app.php';
run_admin();
