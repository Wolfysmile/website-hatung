<?php
// Private page for Hà Tùng: read messages + consent records, download CSV, delete on request.
define('HATUNG', 1);
require __DIR__ . '/_chung.php';
security_headers();
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('ht_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function check_token() { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Phiên làm việc hết hạn, tải lại trang.'); } }

$pw = (string)$CFG['admin_password'];
$configured = $pw !== 'DOI-MAT-KHAU-NAY' && mb_strlen($pw) >= 12;
$error = '';

if ($configured && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (!rate_ok('login', 8)) { $error = 'Sai quá nhiều lần. Thử lại sau 15 phút.'; }
    elseif (hash_equals($pw, (string)$_POST['password'])) { session_regenerate_id(true); $_SESSION['ok'] = time(); header('Location: quan-tri.php'); exit; }
    else { usleep(800000); $error = 'Sai mật khẩu.'; }
}
$logged = $configured && !empty($_SESSION['ok']) && time() - $_SESSION['ok'] < 3600 * 4;

if ($logged && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    $act = $_POST['act'] ?? '';
    if ($act === 'logout') { session_destroy(); header('Location: quan-tri.php'); exit; }
    if ($act === 'test-mail') {
        require __DIR__ . '/_gui-thu.php';
        $ok = send_notice($CFG, 'Thư thử từ website', 'Nếu bạn đọc được thư này thì thư báo lời nhắn mới đã hoạt động.', $err);
        $_SESSION['flash'] = $ok ? ['ok', 'Đã gửi thư thử tới ' . $CFG['notify_email'] . '. Kiểm tra cả thư mục Spam.'] : ['err', 'Chưa gửi được: ' . $err];
        header('Location: quan-tri.php'); exit;
    }
    if ($act === 'delete' && preg_match('/^[a-f0-9]{16}$/', $_POST['id'] ?? '')) {
        $id = $_POST['id'];
        rewrite_entries(function ($es) use ($id) { return array_values(array_filter($es, function ($e) use ($id) { return ($e['id'] ?? '') !== $id; })); });
        header('Location: quan-tri.php?da-xoa=1'); exit;
    }
}

$entries = $logged ? array_reverse(read_entries()) : [];
$cols = ['thoi_gian' => 'Thời gian', 'ten' => 'Tên', 'email' => 'Email', 'so_dien_thoai' => 'Số điện thoại', 'loi_nhan' => 'Lời nhắn', 'dong_y' => 'Đồng ý', 'cau_dong_y' => 'Câu đồng ý', 'phien_ban_chinh_sach' => 'Phiên bản chính sách', 'ngon_ngu' => 'Ngôn ngữ', 'trang' => 'Trang', 'ip' => 'IP', 'trinh_duyet' => 'Trình duyệt', 'id' => 'Mã'];

if ($logged && ($_GET['tai'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="loi-nhan-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Vietnamese correctly
    fputcsv($out, array_values($cols));
    foreach ($entries as $e) {
        // Prefix cells that Excel would treat as formulas
        fputcsv($out, array_map(function ($k) use ($e) { $v = (string)($e[$k] ?? ''); return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; }, array_keys($cols)));
    }
    exit;
}
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Quản trị lời nhắn</title>
<style>
:root{--bg:#0c111c;--s:#1a2131;--fg:#f5f3ee;--m:#9aa3b2;--l:#273045;--a:#c5a572}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.w{max-width:1100px;margin:0 auto;padding:32px 16px}h1{font-size:32px;margin:0 0 8px;letter-spacing:-.02em}p{color:var(--m);margin:0 0 16px}
input[type=password]{font:inherit;width:100%;max-width:360px;padding:12px;border-radius:8px;border:1px solid var(--l);background:var(--s);color:var(--fg)}
button,.btn{font:inherit;font-weight:600;min-height:44px;padding:0 18px;border:0;border-radius:8px;background:var(--a);color:#111827;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.ghost{background:transparent;color:var(--fg);border:1px solid var(--l)}.row{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin:16px 0 24px}
.card{background:var(--s);border:1px solid var(--l);border-radius:12px;padding:20px;margin-bottom:16px}.card h2{font-size:18px;margin:0}.meta{font-size:14px;color:var(--m)}
.msg{white-space:pre-wrap;margin:12px 0;color:var(--fg)}details{font-size:14px;color:var(--m)}dl{display:grid;grid-template-columns:max-content 1fr;gap:4px 16px;margin:8px 0}dt{color:var(--m)}dd{margin:0;color:var(--fg);word-break:break-word}
.err{color:#f0a58f}.ok{color:#9fd3a8}
</style></head><body><div class="w">
<?php if (!$configured): ?>
  <h1>Chưa đặt mật khẩu</h1>
  <p>Mở file <b>cau-hinh.php</b> trên hosting, đổi <b>DOI-MAT-KHAU-NAY</b> thành mật khẩu của bạn (ít nhất 12 ký tự), lưu lại rồi tải lại trang này.</p>
<?php elseif (!$logged): ?>
  <h1>Quản trị lời nhắn</h1>
  <p>Nhập mật khẩu đã đặt trong cau-hinh.php.</p>
  <?php if ($error): ?><p class="err"><?= h($error) ?></p><?php endif; ?>
  <form method="post" class="row"><input type="password" name="password" autocomplete="current-password" aria-label="Mật khẩu" required autofocus><button type="submit">Vào</button></form>
<?php else: ?>
  <h1>Lời nhắn (<?= count($entries) ?>)</h1>
  <p>Lưu tại máy chủ này. Lời nhắn cũ hơn <?= (int)$CFG['keep_days'] ?> ngày tự xóa.</p>
  <?php if (!empty($_SESSION['flash'])): [$k, $m] = $_SESSION['flash']; unset($_SESSION['flash']); ?><p class="<?= $k === 'ok' ? 'ok' : 'err' ?>"><?= h($m) ?></p><?php endif; ?>
  <?php $tb = is_file(data_dir() . '/thu-bao.json') ? json_decode((string)file_get_contents(data_dir() . '/thu-bao.json'), true) : null; if ($tb && empty($tb['ok'])): ?><p class="err">Thư báo gần nhất (<?= h($tb['luc'] ?? '') ?>) chưa gửi được: <?= h($tb['loi'] ?? '') ?></p><?php endif; ?>
  <?php if (isset($_GET['da-xoa'])): ?><p class="ok">Đã xóa vĩnh viễn 1 lời nhắn.</p><?php endif; ?>
  <div class="row">
    <a class="btn" href="quan-tri.php?tai=csv">Tải CSV (mở bằng Excel)</a>
    <form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="act" value="test-mail"><button class="ghost" type="submit">Gửi thư thử</button></form>
    <form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="act" value="logout"><button class="ghost" type="submit">Đăng xuất</button></form>
  </div>
  <?php if (!$entries): ?><p>Chưa có lời nhắn nào.</p><?php endif; ?>
  <?php foreach ($entries as $e): ?>
  <article class="card">
    <h2><?= h($e['ten'] ?? '') ?> · <a style="color:var(--a)" href="mailto:<?= h($e['email'] ?? '') ?>"><?= h($e['email'] ?? '') ?></a></h2>
    <?php if (!empty($e['so_dien_thoai'])): ?><div><a style="color:var(--a)" href="tel:<?= h(preg_replace('/[^\d+]/', '', $e['so_dien_thoai'])) ?>"><?= h($e['so_dien_thoai']) ?></a></div><?php endif; ?>
    <div class="meta"><?= h($e['thoi_gian'] ?? '') ?></div>
    <div class="msg"><?= h($e['loi_nhan'] ?? '') ?></div>
    <details><summary>Bằng chứng đồng ý</summary><dl>
      <?php foreach (['dong_y','cau_dong_y','phien_ban_chinh_sach','ngon_ngu','trang','ip','trinh_duyet','id'] as $k): ?><dt><?= h($cols[$k]) ?></dt><dd><?= h($e[$k] ?? '') ?></dd><?php endforeach; ?>
    </dl></details>
    <form method="post" class="row" style="margin:12px 0 0"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= h($e['id'] ?? '') ?>">
      <label class="meta"><input type="checkbox" required> Khách yêu cầu xóa, tôi chắc chắn</label><button class="ghost" type="submit">Xóa vĩnh viễn</button></form>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</div></body></html>
