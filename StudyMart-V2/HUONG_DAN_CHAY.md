# StudyMart — giao diện mới

Mở XEM_TRUOC.html trực tiếp bằng trình duyệt để xem thiết kế với dữ liệu mẫu, ngay cả khi chưa kết nối MySQL.

## Cài đặt trên XAMPP
1. Giải nén ZIP. Đặt thư mục **StudyMart** (thư mục có index.php, assets, config) vào C:\xampp\htdocs\.
2. Bật Apache và MySQL trong XAMPP.
3. Mở config/settings.php. Bản này mặc định dùng database **studymart**, root, mật khẩu trống, cổng 3306 theo thiết lập XAMPP thông thường. Nếu máy bạn dùng tên/cổng/mật khẩu khác, sửa tại đây (cả khách hàng và admin dùng chung file).
4. Nếu database cũ đã đầy đủ bảng và cột theo DATABASE/studymart_db.sql, không cần import lại. Nếu muốn dùng database mẫu độc lập, import DATABASE/studymart_db.sql để tạo **studymart_db**, rồi đổi $dbname trong config/settings.php thành 'studymart_db'. Không xóa database đang dùng.
5. Truy cập http://localhost/StudyMart/index.php (hoặc thay StudyMart bằng tên thư mục thực tế). Các link chính đã được sửa để chạy trong thư mục con của localhost; không cần đổi DocumentRoot.
6. Quản trị: đăng nhập tài khoản role admin, rồi mở http://localhost/StudyMart/admin/index.php.
7. Nếu không kết nối được cơ sở dữ liệu, kiểm tra tên DB, cổng MySQL trong XAMPP, tài khoản và mật khẩu. Chi tiết lỗi được ghi vào error log Apache/PHP. Không bật hiển thị lỗi DB trên website public.

## Ghi chú
- Giữ các chức năng PHP, MySQL và schema gốc; giao diện mới không yêu cầu thay database.
- CODE/ là bản lưu cũ của nhóm, không phải thư mục chạy website. Chạy index.php tại thư mục gốc.
- Giao diện dùng CSS local, không cần tải Bootstrap từ Internet.
- Banner minh họa được tạo riêng bằng AI. Sản phẩm sử dụng ảnh từ dữ liệu; nếu chưa có ảnh thì hiện placeholder.
- Giao diện xem trước là minh họa dựa trên dữ liệu mẫu, không phải ảnh kết quả runtime PHP.
- Kiểm thử đăng nhập, giỏ hàng, checkout, admin trên XAMPP trước khi nộp. Chuyển khoản chỉ mô phỏng theo source gốc.
