# Đưa website lên hosting iNET (hatung.id.vn)

Gói `website-hatung-inet.zip` chứa toàn bộ website + bộ nhận form bằng PHP.
Lời nhắn và bằng chứng đồng ý được lưu **ngay trên hosting iNET**, không gửi ra nước ngoài.

## Trước khi bắt đầu

- **Gói đang "Dùng thử"**: hosting và email đang ở trạng thái dùng thử. Nhớ thanh toán/kích hoạt chính thức trước khi hết hạn dùng thử, để website và lời nhắn không bị xóa.
- **SSL (https)**: trong trang quản lý hosting, bật SSL miễn phí (Let's Encrypt) cho hatung.id.vn. Website tự chuyển sang https, nên **phải bật SSL trước**, nếu không trang sẽ không mở được.
- **PHP**: chọn PHP 8.1 trở lên (mục PHP selector / Select PHP Version).

## Bước 1. Sao lưu WordPress đang có (nếu có)

Hosting đang cài sẵn WordPress. Website mới là HTML tĩnh nên **không cần WordPress**.
1. Mở **File Manager** (Trình quản lý file), vào thư mục `public_html`.
2. Tạo thư mục mới tên `wp-cu`.
3. Chọn tất cả file/thư mục WordPress trong `public_html` (wp-admin, wp-content, wp-includes, index.php, .htaccess, wp-config.php…) rồi **Move** (Di chuyển) vào `wp-cu`.
   Cần dùng lại thì chỉ việc chuyển ngược ra. Không có gì bị xóa.

## Bước 2. Tải gói website lên

1. Trong `public_html`, bấm **Upload**, chọn file `website-hatung-inet.zip`.
2. Chuột phải vào file zip, chọn **Extract** (Giải nén) ngay trong `public_html`.
3. Kiểm tra: trong `public_html` phải thấy `index.html`, `lien-he.php`, thư mục `assets`, `en`… (không nằm lồng trong một thư mục con).
4. Xóa file zip cho gọn.
5. File `.htaccess` bắt đầu bằng dấu chấm nên có thể bị ẩn. Bật **Show Hidden Files** (Hiện file ẩn) để thấy nó.

## Bước 3. Đặt mật khẩu trang quản trị (bắt buộc)

1. Trong `public_html`, chuột phải `cau-hinh.php`, chọn **Edit**.
2. Đổi `DOI-MAT-KHAU-NAY` thành mật khẩu của bạn (**ít nhất 12 ký tự**), bấm **Save**.
3. Dòng `notify_email` là email nhận thư báo "có lời nhắn mới". Thư báo **không chứa** thông tin khách. Nên đổi sang hộp thư OxMail của iNET (đuôi @hatung.id.vn) để cả thư báo cũng nằm ở Việt Nam. Để trống `''` nếu không muốn nhận.

## Bước 4. Gửi thử

1. Mở https://hatung.id.vn, kéo xuống ô liên hệ, gửi thử một lời nhắn.
2. Thấy dòng "Đã gửi. Tôi sẽ phản hồi trong vòng 24 giờ." là thành công.
3. Mở https://hatung.id.vn/quan-tri.php, nhập mật khẩu ở Bước 3, thấy lời nhắn vừa gửi.

## Thư báo "có lời nhắn mới" gửi qua hộp thư OxMail

Hàm gửi thư mặc định của hosting hay bị Gmail chặn hoặc cho vào Spam. Cách chắc chắn là gửi qua hộp thư OxMail @hatung.id.vn.

1. **Bật DNS cho email**: trong trang quản lý OxMail của iNET, tìm phần cấu hình/kiểm tra DNS. Thêm đủ các bản ghi nó yêu cầu (thường là **MX**, **SPF** dạng TXT, **DKIM** dạng TXT) vào bản ghi tên miền hatung.id.vn.
2. **Lấy thông số SMTP** của OxMail (máy chủ gửi thư, cổng 465 SSL hoặc 587 TLS) trong phần hướng dẫn kết nối ứng dụng email của iNET.
3. Mở `cau-hinh.php`, điền:
   - `smtp_host`: máy chủ gửi thư, ví dụ `'mail.hatung.id.vn'`
   - `smtp_port` và `smtp_secure`: `465` với `'ssl'`, hoặc `587` với `'tls'`
   - `smtp_user`: địa chỉ hộp thư đầy đủ, ví dụ `'lienhe@hatung.id.vn'`
   - `smtp_pass`: mật khẩu hộp thư đó
   - `notify_email`: nơi nhận thư báo (Gmail hoặc chính hộp OxMail)
4. Vào `quan-tri.php`, bấm **Gửi thư thử**. Trang sẽ báo gửi được hay lỗi gì (sai mật khẩu, sai cổng…). Kiểm tra cả thư mục Spam.

## Dùng hằng ngày

- **Xem lời nhắn**: https://hatung.id.vn/quan-tri.php
- **Bằng chứng đồng ý**: bấm "Bằng chứng đồng ý" dưới mỗi lời nhắn (thời gian, câu đồng ý, phiên bản chính sách, IP, trình duyệt).
- **Tải log**: nút **Tải CSV**, mở bằng Excel. Nên tải về cất định kỳ.
- **Khách yêu cầu xóa**: tick ô xác nhận rồi bấm **Xóa vĩnh viễn**.
- **Tự xóa**: lời nhắn cũ hơn 2 năm tự xóa (đúng như chính sách).

## Dữ liệu nằm ở đâu

- Ưu tiên lưu **bên ngoài** `public_html`, trong thư mục `hatung-du-lieu` (người ngoài không mở được).
- Nếu hosting không cho, nó lưu trong `public_html/du-lieu` và đã được khóa bằng `.htaccess`.
- Thử mở https://hatung.id.vn/du-lieu/loi-nhan.jsonl: phải báo lỗi 404/403. Nếu tải được file, báo Claude ngay.

## Khi gặp lỗi

- **Trang trắng hoặc lỗi 500**: kiểm tra phiên bản PHP (mục "Trước khi bắt đầu") và file `cau-hinh.php` còn đủ dấu `'` và `,`.
- **Form báo "Chưa gửi được"**: kiểm tra thư mục `public_html` cho phép ghi file (quyền 755).
- **Không nhận thư báo**: hosting có thể chặn hàm mail(). Lời nhắn vẫn được lưu, chỉ cần vào quan-tri.php xem.
