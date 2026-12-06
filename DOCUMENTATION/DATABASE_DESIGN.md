# DATABASE DESIGN

## 1. Overview
- **Database Management System (DBMS):** MySQL / SQL Server (chọn hệ quản trị nhóm bạn dùng)
- **Database Name:** `studymart_db`

## 2. Tables Structure

### 2.1. `users` (Stores customer and admin accounts)
| Column | Data Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | User ID |
| `full_name` | VARCHAR(100) | NOT NULL | User's full name |
| `email` | VARCHAR(100) | UNIQUE, NOT NULL | Login email |
| `password` | VARCHAR(255) | NOT NULL | Hashed password |
| `role` | ENUM('customer', 'admin') | DEFAULT 'customer' | User role |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation time |

### 2.2. `categories` (Stationery & school supply categories)
| Column | Data Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Category ID |
| `name` | VARCHAR(100) | NOT NULL | Category name (e.g., Pens, Notebooks) |
| `description` | TEXT | NULL | Category description |

### 2.3. `products` (Store products)
| Column | Data Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Product ID |
| `category_id` | INT | FOREIGN KEY (`categories.id`) | Category reference |
| `name` | VARCHAR(150) | NOT NULL | Product name |
| `price` | DECIMAL(10, 2) | NOT NULL | Unit price |
| `stock` | INT | DEFAULT 0 | Available quantity |
| `image_url` | VARCHAR(255) | NULL | Product image path |
| `description` | TEXT | NULL | Product details |

### 2.4. `orders` & `order_items`
- **`orders`**: `id`, `user_id`, `total_amount`, `shipping_address`, `status` (Pending, Processing, Completed, Cancelled), `created_at`.
- **`order_items`**: `id`, `order_id`, `product_id`, `quantity`, `price`.
