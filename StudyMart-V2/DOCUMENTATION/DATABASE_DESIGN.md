# DATABASE DESIGN – STUDYMART

## Overview
- DBMS: MySQL/MariaDB, InnoDB, utf8mb4.
- Database: studymart_db. Source of truth: DATABASE/studymart_db.sql.
- Storefront uses PDO; admin uses MySQLi against the same database.

## Tables
| Table | Purpose | Relationship |
|---|---|---|
| users | Customer/admin accounts | One user can place many orders |
| categories | Product categories | One category has many products |
| products | Product, price, member price and stock | Belongs to one category |
| coupons | Discount code and eligibility | Code is copied to order |
| orders | Customer, delivery, totals, payment and status | Optional user_id for guest checkout |
| order_items | Product lines at purchase time | Belongs to order and references product |

## Important fields
- users.role: member or admin.
- products.price and products.member_price: normal and optional member prices.
- products.stock: available inventory, decremented during checkout.
- orders.subtotal, shipping_fee, discount, coupon_code and total: order calculation snapshot.
- orders.order_status: pending, confirmed, shipping, completed or cancelled.
- orders.payment_status: unpaid or paid.
- order_items.price/subtotal: historical price snapshot.

## ERD
```mermaid
erDiagram
  USERS ||--o{ ORDERS : places
  CATEGORIES ||--o{ PRODUCTS : contains
  ORDERS ||--|{ ORDER_ITEMS : includes
  PRODUCTS ||--o{ ORDER_ITEMS : referenced_by
  USERS { int id PK; string full_name; string email UK; string role }
  CATEGORIES { int id PK; string name }
  PRODUCTS { int id PK; int category_id FK; string name; decimal price; decimal member_price; int stock }
  COUPONS { int id PK; string code UK; string discount_type; decimal discount_value; decimal min_order }
  ORDERS { bigint id PK; int user_id FK; decimal subtotal; decimal shipping_fee; decimal discount; string coupon_code; decimal total; string order_status }
  ORDER_ITEMS { bigint id PK; bigint order_id FK; int product_id FK; int quantity; decimal price; decimal subtotal }
```

## Integrity and transaction rules
- Foreign keys protect category/order relationships.
- Guest orders have NULL user_id.
- Checkout inserts order/items and decrements stock in one transaction.
- Failed checkout rolls back database changes.
- Coupon validity is rechecked server-side during order submission.
- SQL seed products and WELCOME10 are demo data only.
