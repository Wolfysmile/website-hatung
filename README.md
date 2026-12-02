# Website Hà Tùng

Website cá nhân của Hà Tùng: giới thiệu, dự án, âm nhạc và video. Trang tĩnh, chỉ gồm HTML, CSS và JavaScript, không cần cài đặt hay build.

## Cấu trúc
- `index.html`, `gioi-thieu.html`, `du-an.html`, `am-nhac.html`, `videos.html`: các trang tiếng Việt
- `en/`: bản tiếng Anh, cùng tên file
- `assets/css/style.css`: giao diện (màu ở phần `:root` đầu file)
- `assets/js/main.js`: slide ảnh, trình phát nhạc, trình phát video TikTok, form liên hệ
- `assets/img/`, `assets/audio/`: hình ảnh và nhạc
- `_headers`: cấu hình bảo mật cho Netlify (CSP, chống nhúng khung, cache)

## Xuất bản
- **Netlify**: kết nối repo này, để trống Build command, Publish directory là thư mục gốc `/`. Netlify tự đọc file `_headers`.
- **GitHub Pages**: Settings → Pages → Deploy from branch `main`, thư mục `/ (root)`. Lưu ý GitHub Pages không đọc `_headers`.

## Xem thử trên máy
Mở `index.html` bằng trình duyệt, hoặc chạy `python3 -m http.server` trong thư mục này rồi vào http://localhost:8000.

## Form liên hệ (Netlify Forms)

Form gửi vào Netlify Forms, lưu kèm thời điểm và nội dung đồng ý (bằng chứng theo Luật 91/2025/QH15).
Sau lần deploy đầu: Netlify > dự án > **Forms** > **Enable form detection**, rồi deploy lại.
Bật báo về email: **Forms > Submission notifications > Add notification > Email notification**.
Xem / tải log: Forms > chọn form `contact` > **Download as CSV**.
Nếu không chạy trên Netlify, form tự chuyển sang mở ứng dụng email của khách.
