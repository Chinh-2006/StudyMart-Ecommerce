CREATE DATABASE IF NOT EXISTS studymart_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studymart_db;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  role ENUM('member','admin') NOT NULL DEFAULT 'member',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  member_price DECIMAL(12,2) NULL,
  stock INT NOT NULL DEFAULT 0,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_products_price CHECK (price >= 0),
  CONSTRAINT chk_products_member_price CHECK (member_price IS NULL OR member_price >= 0),
  CONSTRAINT chk_products_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL,
  discount_value DECIMAL(12,2) NOT NULL,
  min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
  expires_at DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(255) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  coupon_code VARCHAR(40) NULL,
  total DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(30) NOT NULL,
  order_status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_order_items_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

INSERT INTO categories (name, description)
SELECT 'Bút viết', 'Các loại bút dùng trong học tập và văn phòng'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Bút viết');

INSERT INTO categories (name, description)
SELECT 'Vở và sổ', 'Vở ghi chép và sổ tay'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Vở và sổ');

INSERT INTO categories (name, description)
SELECT 'Dụng cụ học tập', 'Thước, tẩy, compa và dụng cụ học tập'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Dụng cụ học tập');

-- Demo catalog records: add only if the sample name does not already exist.
INSERT INTO products (category_id, name, price, member_price, stock, description, image)
SELECT c.id, 'Bút bi StudyMart xanh', 5000, 4500, 100, 'Bút bi dùng cho ghi chép hằng ngày.', NULL
FROM categories c WHERE c.name = 'Bút viết'
AND NOT EXISTS (SELECT 1 FROM products WHERE name = 'Bút bi StudyMart xanh');

INSERT INTO products (category_id, name, price, member_price, stock, description, image)
SELECT c.id, 'Sổ tay StudyMart A5', 25000, 22000, 60, 'Sổ tay khổ A5 dùng ghi chú và học tập.', NULL
FROM categories c WHERE c.name = 'Vở và sổ'
AND NOT EXISTS (SELECT 1 FROM products WHERE name = 'Sổ tay StudyMart A5');

INSERT INTO products (category_id, name, price, member_price, stock, description, image)
SELECT c.id, 'Thước kẻ 20cm', 8000, 7000, 80, 'Thước kẻ nhựa 20cm.', NULL
FROM categories c WHERE c.name = 'Dụng cụ học tập'
AND NOT EXISTS (SELECT 1 FROM products WHERE name = 'Thước kẻ 20cm');

INSERT INTO coupons (code, discount_type, discount_value, min_order, expires_at, is_active)
SELECT 'WELCOME10', 'percent', 10, 50000, NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM coupons WHERE code = 'WELCOME10');
