<?php
declare(strict_types=1);

/** Local preview until STF supplies its own SMTP connection details. */
function stf_mail_send(string $to, string $subject, string $body): string {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to . $subject)) {
        throw new InvalidArgumentException('Invalid email address or subject.');
    }
    $mode = strtolower(trim((string)(getenv('STF_MAIL_MODE') ?: 'preview')));
    if ($mode === 'preview') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        if ($host !== '' && !preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/', $host)) {
            throw new RuntimeException('Configure STF SMTP before sending staff email on the live server.');
        }
        $directory = STF_PRIVATE . '/mail-preview';
        if (!is_dir($directory) && !mkdir($directory, 0700, true)) { throw new RuntimeException('Could not create the private email preview directory.'); }
        chmod($directory, 0700);
        $path = $directory . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.txt';
        $message = "To: $to\nSubject: $subject\n\n$body\n";
        if (file_put_contents($path, $message, LOCK_EX) === false) { throw new RuntimeException('Could not write the private email preview.'); }
        chmod($path, 0600);
        return 'preview';
    }
    if ($mode !== 'smtp') { throw new RuntimeException('Set STF_MAIL_MODE to preview or smtp.'); }
    stf_smtp_send($to, $subject, $body);
    return 'sent';
}

function stf_smtp_send(string $to, string $subject, string $body): void {
    $host = trim((string)getenv('STF_SMTP_HOST'));
    $port = (int)(getenv('STF_SMTP_PORT') ?: 587);
    $security = strtolower(trim((string)(getenv('STF_SMTP_SECURITY') ?: 'starttls')));
    $username = (string)getenv('STF_SMTP_USER');
    $password = (string)getenv('STF_SMTP_PASSWORD');
    $from = trim((string)getenv('STF_SMTP_FROM'));
    if (!preg_match('/^[a-zA-Z0-9.-]+$/', $host) || $port < 1 || $port > 65535
        || !in_array($security, ['starttls', 'tls'], true) || $username === '' || $password === ''
        || !filter_var($from, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $from . $username . $password)) {
        throw new RuntimeException('STF SMTP settings are incomplete or invalid.');
    }
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $address = ($security === 'tls' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($address, $number, $error, 12, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) { throw new RuntimeException('Could not connect to the configured STF SMTP server.'); }
    stream_set_timeout($socket, 12);
    try {
        stf_smtp_reply($socket, 220);
        stf_smtp_write($socket, "EHLO stfrevenue.local\r\n");
        $capabilities = stf_smtp_reply($socket, 250);
        if ($security === 'starttls') {
            if (!preg_match('/(?:^|\n)250[ -]STARTTLS\b/i', $capabilities)) { throw new RuntimeException('STF SMTP server did not offer STARTTLS.'); }
            stf_smtp_write($socket, "STARTTLS\r\n");
            stf_smtp_reply($socket, 220);
            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new RuntimeException('STF SMTP TLS negotiation failed.');
            }
            stf_smtp_write($socket, "EHLO stfrevenue.local\r\n");
            $capabilities = stf_smtp_reply($socket, 250);
        }
        if (preg_match('/(?:^|\n)250[ -]AUTH\b[^\r\n]*\bPLAIN\b/i', $capabilities)) {
            stf_smtp_write($socket, 'AUTH PLAIN ' . base64_encode("\0$username\0$password") . "\r\n");
            stf_smtp_reply($socket, 235);
        } elseif (preg_match('/(?:^|\n)250[ -]AUTH\b[^\r\n]*\bLOGIN\b/i', $capabilities)) {
            stf_smtp_write($socket, "AUTH LOGIN\r\n"); stf_smtp_reply($socket, 334);
            stf_smtp_write($socket, base64_encode($username) . "\r\n"); stf_smtp_reply($socket, 334);
            stf_smtp_write($socket, base64_encode($password) . "\r\n"); stf_smtp_reply($socket, 235);
        } else { throw new RuntimeException('STF SMTP server did not offer a supported authentication method.'); }
        stf_smtp_write($socket, "MAIL FROM:<$from>\r\n"); stf_smtp_reply($socket, 250);
        stf_smtp_write($socket, "RCPT TO:<$to>\r\n"); stf_smtp_reply($socket, 250);
        stf_smtp_write($socket, "DATA\r\n"); stf_smtp_reply($socket, 354);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = "From: STF Revenue Post Admin <$from>\r\nTo: <$to>\r\nSubject: $encodedSubject\r\n" .
            'Date: ' . gmdate('D, d M Y H:i:s +0000') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
        $message = $headers . "\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"), "\r\n") . "\r\n";
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message);
        stf_smtp_write($socket, $message . ".\r\n"); stf_smtp_reply($socket, 250);
        stf_smtp_write($socket, "QUIT\r\n"); stf_smtp_reply($socket, 221);
    } finally { fclose($socket); }
}

function stf_smtp_write($socket, string $command): void {
    while ($command !== '') {
        $written = fwrite($socket, $command);
        if ($written === false || $written === 0) { throw new RuntimeException('STF SMTP connection closed while sending.'); }
        $command = substr($command, $written);
    }
}

function stf_smtp_reply($socket, int $expected): string {
    $reply = '';
    for ($i = 0; $i < 30; $i++) {
        $line = fgets($socket, 515);
        if ($line === false || !preg_match('/^(\d{3})([ -])/', $line, $match)) { throw new RuntimeException('Invalid reply from STF SMTP server.'); }
        $reply .= $line;
        if ($match[2] === ' ') {
            if ((int)$match[1] !== $expected) { throw new RuntimeException('STF SMTP server rejected the email request (' . $match[1] . ').'); }
            return $reply;
        }
    }
    throw new RuntimeException('STF SMTP reply was too long.');
}
