# Checklist mỗi lần up web hatung.id.vn

Dùng lại cho mỗi lần cập nhật website. Tick `[x]` khi xong từng mục.

## A. Trước khi up (trên bản xem trước)

- [ ] Đọc lại nội dung đã sửa trên cả bản tiếng Việt và tiếng Anh, không sót chữ.
- [ ] Bấm thử mọi link và nút mới (email, TikTok, chính sách, menu).
- [ ] Xem trên máy tính, máy tính bảng, điện thoại: có chỗ hở hay vỡ bố cục không.
- [ ] Hỏi rõ: file nào đổi, có file nào không được ghi đè không (`cau-hinh.php` phải **không** nằm trong gói).
- [ ] Nếu đổi nội dung chính sách: câu trong chính sách có còn đúng với thực tế web làm không.

## B. Khi up

- [ ] Sao lưu bản đang chạy (tải `public_html` về máy hoặc nén lại).
- [ ] Tải gói zip lên `public_html`, giải nén ghi đè, xóa file zip.

## C. Sau khi up

- [ ] Mở web bằng **Ctrl+F5** (hoặc cửa sổ ẩn danh), kiểm tra dòng "bản" cuối trang chính sách.
- [ ] Mở thử trang chủ, Dự án, Giới thiệu, Video, Âm nhạc, Bảo mật, và cả bản `/en/`.
- [ ] Gửi thử 1 lời nhắn qua form, tick ô đồng ý, xem có báo thành công không.
- [ ] Vào `quan-tri.php`: lời nhắn có lưu, kèm phiên bản và câu đồng ý đúng không.
- [ ] Kiểm tra hộp thư contact@ có nhận thư báo không.
- [ ] Thử form khi **không** tick ô đồng ý: phải bị chặn.
- [ ] Nhờ Claude kiểm tra lại bản đang chạy.

## D. Việc định kỳ

- [ ] Dọn hộp thư contact@ và file CSV đã tải về, mỗi 6 tháng.
- [ ] Hạn hồ sơ tên miền VNNIC: **12/12/2026**.
- [ ] Thêm SSL cho `www.hatung.id.vn` nếu chưa có.
