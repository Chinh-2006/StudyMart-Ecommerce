# HƯỚNG DẪN CÀI ĐẶT STUDYMART (XAMPP)

## Yêu cầu
Windows 10/11, XAMPP with Apache, MySQL/MariaDB and PHP 8.1+, browser.

## Cài source
1. Download/clone repository.
2. Put project at C:\xampp\htdocs\StudyMart.
3. Start Apache and MySQL in XAMPP.

**Important URL note:** the current app uses root-relative paths such as /products.php. To run without changing paths, configure Apache DocumentRoot to point directly to C:\xampp\htdocs\StudyMart and open http://localhost/. If you use http://localhost/StudyMart/, those absolute paths must be adjusted first.

## Import database
1. Open http://localhost/phpmyadmin.
2. Choose Import and select DATABASE/studymart_db.sql.
3. Import creates studymart_db, tables, sample products and WELCOME10 demo coupon.

## Database connection
Defaults in config/db.php and admin/includes/db.php:
- Host localhost
- Database studymart_db
- Username root
- Password blank (default XAMPP)
Update both files if local MySQL credentials differ.

## Create admin account
1. Register through the website.
2. In phpMyAdmin, select studymart_db and SQL.
3. Run this statement with the registered email:
```sql
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```
4. Sign out and sign in again.

## URLs when Apache DocumentRoot points to project
- Home: http://localhost/
- Products: http://localhost/products.php
- Register: http://localhost/auth/register.php
- Login: http://localhost/auth/login.php
- Admin: http://localhost/admin/

## Test checklist
1. Confirm product list loads from database.
2. Search and change category; results should update without full page reload.
3. Add item, update quantity and remove from cart.
4. Place guest order.
5. Register/login as member; check configured member price.
6. Apply WELCOME10 to a cart subtotal of at least 50,000 VND.
7. Admin creates/edits/deletes products and categories; manage coupons/orders.
8. Confirm stock decreases after successful order.
9. Check phone and desktop layouts.

## Safety and limitations
Do not commit real passwords/customer/payment data. Bank transfer is simulated. Do not claim the app is fully working until the checklist has been run on the team's XAMPP/MySQL environment.
