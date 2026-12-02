<?php
// Minimal authenticated SMTP sender (SSL on 465 or STARTTLS on 587), no external libraries.
if (!defined('HATUNG')) { http_response_code(404); exit; }

function smtp_send(array $c, string $to, string $subject, string $body, ?string &$err = null): bool {
    $host = trim((string)($c['smtp_host'] ?? ''));
    $port = (int)($c['smtp_port'] ?? 465);
    $secure = strtolower((string)($c['smtp_secure'] ?? 'ssl'));
    $user = (string)($c['smtp_user'] ?? '');
    $pass = (string)($c['smtp_pass'] ?? '');
    $from = $user;
    $err = null;
    if ($host === '' || $user === '' || $pass === '') { $err = 'Chưa điền đủ smtp_host, smtp_user, smtp_pass trong cau-hinh.php.'; return false; }

    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $s = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) { $err = "Không kết nối được $host:$port ($errstr). Kiểm tra smtp_host, smtp_port, smtp_secure."; return false; }
    stream_set_timeout($s, 15);

    $read = function () use ($s) { $out = ''; while (($line = fgets($s, 1024)) !== false) { $out .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; } return $out; };
    $cmd = function (string $line, array $ok) use ($s, $read, &$err) {
        if ($line !== '') fwrite($s, $line . "\r\n");
        $r = $read(); $code = (int)substr($r, 0, 3);
        if (!in_array($code, $ok, true)) { $err = 'Máy chủ thư trả lời: ' . trim($r); return false; }
        return true;
    };
    $ehlo = 'EHLO ' . (preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? '') ?: 'localhost');

    $ok = $cmd('', [220]) && $cmd($ehlo, [250]);
    if ($ok && $secure === 'tls') {
        $ok = $cmd('STARTTLS', [220]) && stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) && $cmd($ehlo, [250]);
        if (!$ok && !$err) $err = 'Không bật được mã hóa STARTTLS.';
    }
    if ($ok) $ok = $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode($user), [334]);
    if ($ok && !$cmd(base64_encode($pass), [235])) { $err = 'Sai tên đăng nhập hoặc mật khẩu hộp thư (smtp_user / smtp_pass).'; $ok = false; }
    if ($ok) $ok = $cmd("MAIL FROM:<$from>", [250]) && $cmd("RCPT TO:<$to>", [250, 251]) && $cmd('DATA', [354]);
    if ($ok) {
        $site = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? '') ?: 'website';
        $headers = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode('Website ' . $site) . "?= <$from>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($from, '@'), 1) ?: $site) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n") . ".";
        $ok = $cmd($data, [250]);
    }
    @fwrite($s, "QUIT\r\n"); @fclose($s);
    return $ok;
}

// Sends the "new message" alert. Uses SMTP when configured, otherwise PHP mail(). Records the last error.
function send_notice(array $c, string $subject, string $body, ?string &$err = null): bool {
    $to = trim((string)($c['notify_email'] ?? ''));
    $err = null;
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) { $err = 'Chưa điền notify_email hợp lệ.'; return false; }
    if (trim((string)($c['smtp_host'] ?? '')) !== '') {
        $ok = smtp_send($c, $to, $subject, $body, $err);
    } else {
        $site = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? '') ?: 'website';
        $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, "Content-Type: text/plain; charset=UTF-8\r\nFrom: no-reply@$site");
        if (!$ok) $err = 'Hàm mail() của hosting không gửi được. Hãy điền phần SMTP trong cau-hinh.php.';
    }
    @file_put_contents(data_dir() . '/thu-bao.json', json_encode(['luc' => date('Y-m-d H:i:s'), 'ok' => $ok, 'loi' => $err], JSON_UNESCAPED_UNICODE));
    return $ok;
}
