# StudyMart V2 — System design

## Architecture
PHP 8.1+, MySQL/MariaDB, PDO (shop + customer features), MySQLi (legacy admin), JavaScript Fetch API, CSS local. XAMPP demo. No paid service or real payment.
V2 is configured with a separate database and session cookie. Existing categories, products, members, orders, discounts and images are copied from the user's own export. No personal SQL dump is distributed with the code.

## Use cases
| Actor | Use cases |
|---|---|
| Guest | Browse/search/filter/sort/page, detail, cart, checkout guest, view own most recent guest confirmation, register/login |
| Member | Guest shopping + member price, edit profile, change password, own order history/detail, save/remove favorite, review purchased and completed item |
| Admin | Manage products/categories/coupons, upload pictures, search customer records and orders, import UTF-8 CSV, update orders/status, revenue report and chart |

Mermaid use-case overview:
```mermaid
flowchart LR
 G[Guest] --> P[Browse catalogue]
 G --> C[Cart and checkout]
 G --> A[Register / login]
 M[Member] --> P
 M --> C
 M --> H[Profile and password]
 M --> O[Own order history]
 M --> F[Favorites]
 M --> V[Review completed purchase]
 AD[Administrator] --> U[Customer records]
 AD --> I[Product category and coupon CRUD]
 AD --> CSV[Import CSV]
 AD --> OM[Manage order states]
 AD --> R[Revenue reports]
```

## ERD
Actual V2 database uses the exported schema from studymart. Orders already have user_id and may be NULL (guest). New FK types match export: users.id INT UNSIGNED, products.id signed INT.
```mermaid
erDiagram
 USERS ||--o{ FAVORITES : saves
 PRODUCTS ||--o{ FAVORITES : saved_in
 USERS ||--o{ REVIEWS : writes
 PRODUCTS ||--o{ REVIEWS : receives
 CATEGORIES ||--o{ PRODUCTS : contains
 USERS o|--o{ ORDERS : places
 ORDERS ||--o{ ORDER_ITEMS : includes
 PRODUCTS ||--o{ ORDER_ITEMS : purchased
 USERS {
  int id PK
  string full_name
  string email UK
  string password
  string role
 }
 CATEGORIES {
  int id PK
  string name
 }
 PRODUCTS {
  int id PK
  int category_id FK
  decimal price
  decimal member_price
  int stock
  string image
 }
 ORDERS {
  int id PK
  int user_id "nullable; logical relationship"
  decimal total
  string coupon_code "historical reference"
  string order_status
  string payment_status
 }
 ORDER_ITEMS {
  int id PK
  int order_id FK
  int product_id FK
  int quantity
  decimal price
  decimal subtotal
 }
 COUPONS {
  int id PK
  string code UK
  decimal discount_value
  date expires_at
 }
 FAVORITES {
  int user_id PK,FK
  int product_id PK,FK
 }
 REVIEWS {
  int id PK
  int user_id FK
  int product_id FK
  int rating
  string comment
 }
```
Coupon code in orders is historical text, not an enforced FK. Existing user_id in orders is a logical relationship without FK in supplied export; V2 does not rewrite legacy orders. One review per member/product enforced by unique key.

## Activity: order and payment
```mermaid
flowchart TD
 B[Browse and choose product] --> C[Cart]
 C --> D[Delivery and coupon]
 D --> E{Stock and coupon valid?}
 E -- No --> C
 E -- Yes --> F[Transaction: order, items and stock decrement]
 F --> P{Payment method}
 P -- COD --> A[Admin confirms]
 P -- Bank demo --> Q[QR demo and amount]
 Q --> V[Admin marks paid]
 V --> A
 A --> S[Shipping]
 S --> T[Completed]
 T --> R[Revenue counted if paid]
 E --> X[No stock change if transaction fails]
 A --> K{Cancelled before completion?}
 K -- Eligible --> Z[Restore stock once]
```
Order transitions: pending -> confirmed -> shipping -> completed. Cancel allowed for eligible nonterminal orders; simulated bank orders already marked paid cannot be cancelled until the payment flag is reversed before shipping. No real refund processing. COD auto-paid on completion. Bank requires paid before shipping. Revenue includes completed and paid orders, grouped by original order creation date (not accounting settlement date).

## Security changes
- Server-side CSRF validation on POST; logout changed to POST.
- Password hashing and verification, current-password requirement for updates, regenerate session at login/password change, strict mode, HttpOnly + SameSite=Lax; HTTPS cookie only on HTTPS.
- Session-based login attempt limiter (not distributed/IP-based).
- Admin role checked from database each request, member orders constrained by user ID, guest confirmation restricted to session.
- Prepared SQL and allowed sort values; stock check and decrement in transaction; uploaded images restricted by actual image type, dimensions and size, random filename.
- Apache .htaccess rules deny direct access to config/docs/SQL and script-like files in uploads. Requires Apache AllowOverride.
- Output escaped; raw error messages are logged rather than displayed on most requests.

## Scope limitations
No real payment, payment callback, email reset, delivery integrations, actual refund system, moderation dashboard, or production-grade audit/monitoring. No cross-session revocation on password change. CSV skips duplicate names within normal single-admin usage; simultaneous imports are not protected by unique product names. No persistent login throttling across browser sessions. User order history limited to latest 100 (older orders can be reached via direct authorized ID if known). Data export contains test or personal information; never publish it.
