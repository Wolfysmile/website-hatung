<?php
// Receives the contact form, stores the message with a consent record on this (Vietnamese) server.
define('HATUNG', 1);
require __DIR__ . '/_chung.php';
security_headers();

$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
$en = ($_POST['lang'] ?? '') === 'en';

function reply(int $code, bool $ok, string $vi, string $en_msg): void {
    global $wantsJson, $en;
    http_response_code($code);
    $msg = $en ? $en_msg : $vi;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $back = $en ? 'en/index.html#lien-he' : 'index.html#lien-he';
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Hà Tùng</title>'
           . '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#0c111c;color:#f5f3ee;font:18px/1.6 system-ui,sans-serif;padding:24px">'
           . '<div style="max-width:32rem"><p>' . htmlspecialchars($msg) . '</p><p><a style="color:#c5a572" href="' . $back . '">' . ($en ? 'Back to the site' : 'Quay lại website') . '</a></p></div>';
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); reply(405, false, 'Trang này chỉ nhận lời nhắn từ form liên hệ.', 'This page only accepts the contact form.'); }

// Only accept posts from this site's own pages
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) {
    reply(403, false, 'Lời nhắn không hợp lệ.', 'Invalid request.');
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 20000) reply(413, false, 'Lời nhắn quá dài.', 'Message too long.');

$clean = function (string $k, int $max): string {
    $v = trim((string)($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max, 'UTF-8');
};

// Honeypot: real people never see or fill this field
if ($clean('website', 200) !== '') reply(200, true, 'Đã gửi. Tôi sẽ phản hồi trong vòng 24 giờ.', 'Sent. I will reply within 24 hours.');

$name = $clean('name', 100);
$email = $clean('email', 254);
$phone = $clean('phone', 20);
$message = $clean('message', 1500);
$consent = $clean('consent', 10);
$consentVersion = $clean('consent_version', 60);
$page = $clean('page', 200);

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    reply(422, false, 'Vui lòng điền đủ tên, email đúng và lời nhắn.', 'Please fill in your name, a valid email and a message.');
}
$digits = preg_replace('/\D/', '', $phone);
if ($phone !== '' && (!preg_match('/^\+?[\d\s().-]+$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15)) {
    reply(422, false, 'Số điện thoại chưa đúng, ví dụ: 0912 345 678.', 'That phone number does not look right.');
}
// Proof of consent: store the server's own sentence for this notice version, never the text the browser sent
$consents = require __DIR__ . '/_dong-y.php';
if ($consent !== 'yes' || !is_array($consents) || !isset($consents[$consentVersion])) {
    reply(422, false, 'Bạn cần đồng ý với chính sách bảo mật để gửi. Hãy tải lại trang rồi thử lại.', 'Please agree to the privacy notice to send. Reload the page and try again.');
}
$consentText = $consents[$consentVersion];
if (!rate_ok('form', (int)$CFG['rate_limit'])) {
    reply(429, false, 'Bạn gửi hơi nhanh. Thử lại sau ít phút nhé.', 'Too many messages. Please try again in a few minutes.');
}

$entry = [
    'id' => bin2hex(random_bytes(8)),
    'ts' => time(),
    'thoi_gian' => date('Y-m-d H:i:s P'),
    'ten' => $name,
    'email' => $email,
    'so_dien_thoai' => $phone,
    'loi_nhan' => $message,
    'dong_y' => 'có',
    'cau_dong_y' => $consentText,
    'phien_ban_chinh_sach' => $consentVersion,
    'ngon_ngu' => $en ? 'en' : 'vi',
    'trang' => $page,
    'ip' => client_ip(),
    'trinh_duyet' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300, 'UTF-8'),
];

try {
    purge_old();
    rewrite_entries(function ($es) use ($entry) { $es[] = $entry; return $es; });
} catch (Throwable $t) {
    reply(500, false, 'Chưa lưu được lời nhắn. Bạn gửi email trực tiếp giúp tôi nhé.', 'Could not save your message. Please email me directly.');
}

// Notification without any personal data, so nothing about the visitor leaves this server
require __DIR__ . '/_gui-thu.php';
$site = preg_replace('/[^a-z0-9.\-]/i', '', $host) ?: 'website';
send_notice($CFG, 'Có lời nhắn mới trên ' . $site, "Có 1 lời nhắn mới lúc " . date('H:i d/m/Y') . ".\r\nXem tại: https://$site/quan-tri.php\r\n\r\nThư này không chứa thông tin của khách; nội dung chỉ lưu trên máy chủ.");

reply(200, true, 'Đã gửi. Tôi sẽ phản hồi trong vòng 24 giờ.', 'Sent. I will reply within 24 hours.');
