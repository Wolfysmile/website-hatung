<?php
// CẤU HÌNH FORM LIÊN HỆ. Sửa những chỗ có chữ "SỬA".
// File này là PHP nên người ngoài mở bằng trình duyệt chỉ thấy trang trắng.
if (!defined('HATUNG')) { http_response_code(404); exit; }

return [
    // SỬA: mật khẩu vào trang quan-tri.php. Ít nhất 12 ký tự, đừng dùng lại mật khẩu khác.
    'admin_password' => 'DOI-MAT-KHAU-NAY',

    // Email nhận thông báo "có lời nhắn mới". Thư báo KHÔNG chứa tên, email hay nội dung của khách.
    // Để trống '' nếu không muốn nhận thư báo.
    'notify_email' => 'hatung.speaker@gmail.com',

    // SỬA: hộp thư dùng để GỬI thư báo (hộp thư OxMail @hatung.id.vn của iNET).
    // Lấy thông số SMTP trong phần cài đặt/hướng dẫn kết nối của OxMail. Để trống smtp_host thì dùng mail() của hosting.
    'smtp_host'   => '',          // ví dụ: 'mail.hatung.id.vn'
    'smtp_port'   => 465,         // 465 đi với 'ssl', 587 đi với 'tls'
    'smtp_secure' => 'ssl',       // 'ssl' hoặc 'tls'
    'smtp_user'   => '',          // địa chỉ hộp thư đầy đủ, ví dụ: 'lienhe@hatung.id.vn'
    'smtp_pass'   => '',          // mật khẩu hộp thư đó

    // Lời nhắn cũ hơn số ngày này sẽ tự xóa (chính sách ghi tối đa 2 năm).
    'keep_days' => 730,

    // Chống spam: mỗi địa chỉ IP gửi tối đa bao nhiêu lời nhắn trong 15 phút.
    'rate_limit' => 5,
];
