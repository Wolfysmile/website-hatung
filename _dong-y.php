<?php
// TẠO TỰ ĐỘNG bởi build.py, đừng sửa tay. Câu đồng ý chuẩn theo từng phiên bản chính sách;
// lien-he.php lưu câu ở đây làm bằng chứng, không dùng câu trình duyệt gửi lên.
if (!defined('HATUNG')) { http_response_code(404); exit; }
return json_decode(<<<'JSON'
{
 "Chính sách 02/12/2026, bản 3": "Tôi đã đọc Chính sách bảo mật và đồng ý để Hà Tùng thu thập, sử dụng họ tên, email, số điện thoại (nếu có) và lời nhắn của tôi chỉ để phản hồi, trao đổi về dự án. Tôi có thể xem, sửa, xóa dữ liệu hoặc rút lại đồng ý bất cứ lúc nào.",
 "Privacy notice 2026-12-02, v3": "I have read the Privacy notice and agree that Hà Tùng may collect and use my name, email, phone number (if given) and message only to reply and discuss my project. I can view, correct or delete my data or withdraw consent at any time.",
 "Chính sách 03/12/2026, bản 4": "Tôi đã đọc Chính sách bảo mật và đồng ý để Hà Tùng thu thập, sử dụng họ tên, email, số điện thoại (nếu có), lời nhắn của tôi, cùng thời điểm gửi, địa chỉ IP và trình duyệt (để lưu bằng chứng đồng ý, chống spam), chỉ để phản hồi, trao đổi về dự án. Tôi có thể xem, sửa, xóa, hạn chế, phản đối việc xử lý hoặc rút lại đồng ý bất cứ lúc nào, cùng các quyền khác nêu trong Chính sách.",
 "Privacy notice 2026-12-03, v4": "I have read the Privacy notice and agree that Hà Tùng may collect and use my name, email, phone number (if given) and message, plus the time sent, my IP address and browser (kept as proof of consent and to block spam), only to reply and discuss my project. I can view, correct, delete, restrict or object to the use of my data, or withdraw consent, at any time, along with the other rights in the notice."
}
JSON
, true);
