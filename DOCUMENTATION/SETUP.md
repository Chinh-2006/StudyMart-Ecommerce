# HƯỚNG DẪN CÀI ĐẶT STUDYMART (XAMPP)

## 1. Yêu cầu
- Windows 10/11
- XAMPP có Apache và MySQL
- PHP 8.1 trở lên (PHP 8.2 trên XAMPP phù hợp)
- Trình duyệt web

## 2. Đưa source vào XAMPP
1. Tải hoặc clone repository.
2. Đặt toàn bộ source vào `C:\\xampp\\htdocs\\StudyMart`.
3. Mở XAMPP Control Panel và bật **Apache** cùng **MySQL**.

## 3. Tạo cơ sở dữ liệu
1. Mở `http://localhost/phpmyadmin`.
2. Chọn tab **Import**.
3. Chọn file `DATABASE/studymart_db.sql`.
4. Nhấn **Import/Go**. File SQL sẽ tạo database `studymart_db` cùng các bảng cần thiết.

## 4. Cấu hình kết nối
Mặc định trong `config/db.php` và `admin/includes/db.php`:
- Host: `localhost`
- Database: `studymart_db`
- Username: `root`
- Password: để trống (mặc định XAMPP)

Nếu máy bạn đặt mật khẩu MySQL, hãy cập nhật cả hai file kết nối.

## 5. Chạy website
Mở:
- Trang chủ: `http://localhost/StudyMart/`
- Danh sách sản phẩm: `http://localhost/StudyMart/products.php`
- Đăng ký: `http://localhost/StudyMart/auth/register.php`
- Đăng nhập: `http://localhost/StudyMart/auth/login.php`
- Quản trị: `http://localhost/StudyMart/admin/`

## 6. Tạo tài khoản quản trị
Đăng ký tài khoản bình thường trên website. Sau đó vào phpMyAdmin, chọn database `studymart_db`, tab SQL và chạy (thay email bằng email tài khoản vừa đăng ký):

```sql
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```

Đăng xuất và đăng nhập lại để session nhận quyền quản trị mới.

## 7. Luồng kiểm thử gợi ý
1. Đăng ký thành viên và đăng nhập.
2. Admin tạo danh mục và sản phẩm, nhập tồn kho.
3. Thành viên tìm kiếm sản phẩm, xem chi tiết và thêm vào giỏ.
4. Cập nhật số lượng, tiến hành checkout và đặt đơn.
5. Admin xem đơn, xác nhận, chuyển đang giao và hoàn thành.
6. Kiểm tra tồn kho và báo cáo doanh thu.

## 8. Lưu ý
- Ứng dụng dùng PHP thuần, PDO cho khu vực khách hàng và MySQLi cho khu vực admin; cả hai kết nối cùng database `studymart_db`.
- Chức năng thanh toán ngân hàng hiện là mô phỏng, không kết nối cổng thanh toán thật.
- Không đưa mật khẩu, file cấu hình bí mật hoặc dữ liệu khách hàng thật lên GitHub.
- Chưa chạy kiểm thử trực tiếp trên máy XAMPP của nhóm; cần làm theo checklist trước khi demo/nộp.
