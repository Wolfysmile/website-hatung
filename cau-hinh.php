<?php
// CẤU HÌNH FORM LIÊN HỆ. Chỉ cần sửa 2 dòng có chữ "SỬA".
// File này là PHP nên người ngoài mở bằng trình duyệt chỉ thấy trang trắng.
if (!defined('HATUNG')) { http_response_code(404); exit; }

return [
    // SỬA: mật khẩu vào trang quan-tri.php. Ít nhất 12 ký tự, đừng dùng lại mật khẩu khác.
    'admin_password' => 'DOI-MAT-KHAU-NAY',

    // SỬA (nếu muốn): email nhận thông báo "có lời nhắn mới". Thư báo KHÔNG chứa tên, email hay nội dung của khách.
    // Để trống '' nếu không muốn nhận thư báo.
    'notify_email' => 'hatung.speaker@gmail.com',

    // Lời nhắn cũ hơn số ngày này sẽ tự xóa (chính sách ghi tối đa 2 năm).
    'keep_days' => 730,

    // Chống spam: mỗi địa chỉ IP gửi tối đa bao nhiêu lời nhắn trong 15 phút.
    'rate_limit' => 5,
];
