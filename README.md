# StudyMart – E-Commerce Website

StudyMart là website thương mại điện tử bán văn phòng phẩm và dụng cụ học tập, xây dựng bằng PHP thuần, MySQL, HTML, CSS và JavaScript.

## Chức năng hiện có
- Trang chủ và sản phẩm nổi bật.
- Danh sách sản phẩm, tìm kiếm AJAX và lọc danh mục.
- Trang chi tiết sản phẩm.
- Đăng ký, đăng nhập, đăng xuất; phân quyền member/admin.
- Giá thành viên (nếu sản phẩm có cấu hình member_price).
- Giỏ hàng theo session, cập nhật/xóa số lượng.
- Checkout, tính phí giao hàng và kiểm tra tồn kho trong transaction.
- Trang quản trị: sản phẩm, danh mục, đơn hàng, mã giảm giá, báo cáo.
- Cập nhật trạng thái đơn và hoàn kho khi hủy đơn.

## Cài đặt nhanh
Xem [DOCUMENTATION/SETUP.md](DOCUMENTATION/SETUP.md). Database schema nằm tại [DATABASE/studymart_db.sql](DATABASE/studymart_db.sql).

## Công nghệ
- PHP 8.1+
- MySQL / MariaDB
- PDO (storefront) và MySQLi (admin)
- Bootstrap 5, JavaScript Fetch API
- XAMPP để chạy local

## Trạng thái
Đây là phiên bản tích hợp phục vụ checkpoint. Cần chạy kiểm thử thực tế trên XAMPP với database được import trước khi kết luận mọi luồng hoạt động hoàn toàn.
