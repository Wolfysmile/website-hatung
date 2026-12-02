<?php
// Shared helpers for the contact form and the admin page. Not meant to be opened directly.
if (!defined('HATUNG')) { http_response_code(404); exit; }

date_default_timezone_set('Asia/Ho_Chi_Minh');
$CFG = require __DIR__ . '/cau-hinh.php';

// Data lives outside the web folder when the host allows it; otherwise in a locked folder inside it.
function data_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $outside = dirname(__DIR__) . '/hatung-du-lieu';
    if ((is_dir($outside) || @mkdir($outside, 0700)) && is_writable($outside)) return $dir = $outside;
    $inside = __DIR__ . '/du-lieu';
    if (!is_dir($inside)) @mkdir($inside, 0700);
    if (!is_file($inside . '/.htaccess')) @file_put_contents($inside . '/.htaccess', "Require all denied\nDeny from all\n");
    if (!is_file($inside . '/index.html')) @file_put_contents($inside . '/index.html', '');
    return $dir = $inside;
}
function log_file(): string { return data_dir() . '/loi-nhan.jsonl'; }

function read_entries(): array {
    $f = log_file();
    if (!is_file($f)) return [];
    $out = [];
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $e = json_decode($line, true);
        if (is_array($e)) $out[] = $e;
    }
    return $out;
}

// Rewrite the whole log under an exclusive lock; $fn gets the entries and returns the ones to keep.
function rewrite_entries(callable $fn): void {
    $h = fopen(log_file(), 'c+');
    if (!$h) throw new RuntimeException('Không mở được file lưu.');
    flock($h, LOCK_EX);
    $entries = [];
    while (($line = fgets($h)) !== false) { $e = json_decode($line, true); if (is_array($e)) $entries[] = $e; }
    $keep = $fn($entries);
    ftruncate($h, 0); rewind($h);
    foreach ($keep as $e) fwrite($h, json_encode($e, JSON_UNESCAPED_UNICODE) . "\n");
    fflush($h); flock($h, LOCK_UN); fclose($h);
    @chmod(log_file(), 0600);
}

function purge_old(): void {
    global $CFG;
    $limit = time() - 86400 * (int)$CFG['keep_days'];
    rewrite_entries(function ($es) use ($limit) { return array_values(array_filter($es, function ($e) use ($limit) { return ($e['ts'] ?? 0) >= $limit; })); });
}

function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }

// Simple sliding-window limiter stored in the data folder, keyed by a hash of the IP.
function rate_ok(string $bucket, int $max, int $window = 900): bool {
    $f = data_dir() . '/gioi-han.json';
    $h = fopen($f, 'c+'); if (!$h) return true;
    flock($h, LOCK_EX);
    $data = json_decode(stream_get_contents($h) ?: '{}', true) ?: [];
    $now = time(); $key = $bucket . ':' . hash('sha256', client_ip());
    foreach ($data as $k => $list) { $data[$k] = array_values(array_filter($list, function ($t) use ($now, $window) { return $t > $now - $window; })); if (!$data[$k]) unset($data[$k]); }
    $ok = count($data[$key] ?? []) < $max;
    if ($ok) $data[$key][] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($data)); fflush($h); flock($h, LOCK_UN); fclose($h);
    @chmod($f, 0600);
    return $ok;
}

function security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
}
