# STUDYMART – FUNCTIONAL REQUIREMENTS

## Actors
- Guest: browse/search/filter products, view details, manage cart and checkout without registering.
- Member: guest shopping features plus login and configured member prices.
- Administrator: manage products, categories, coupons, orders and basic sales reports.

## Core requirements
| ID | Actor | Requirement | Expected result |
|---|---|---|---|
| FR-01 | Guest/Member | Browse catalog | Products load from MySQL |
| FR-02 | Guest/Member | Search/filter | Fetch API updates results asynchronously |
| FR-03 | Guest/Member | Product details | Description, price and stock are shown |
| FR-04 | Guest/Member | Cart | Add/update/remove session cart items |
| FR-05 | Guest | Guest checkout | Order saved with NULL user_id |
| FR-06 | Member | Register/login/logout | Hashed password and session |
| FR-07 | Member | Member price | Configured member price is applied |
| FR-08 | Guest/Member | Checkout | Delivery/payment data validated |
| FR-09 | Guest/Member | Coupon | Active, unexpired and minimum-order rules checked |
| FR-10 | System | Stock control | Stock checked/decremented in transaction |
| FR-11 | Admin | Product/category CRUD | Create, read, update, delete |
| FR-12 | Admin | Order management | View and update permitted statuses |
| FR-13 | Admin | Coupon management | Create/edit/activate/deactivate/delete |
| FR-14 | Admin | Sales report | Completed revenue, order counts, top products |

## Non-functional requirements
- Responsive Bootstrap UI.
- Prepared statements for database operations.
- password_hash/password_verify for passwords.
- htmlspecialchars for user-controlled output.
- Guest order confirmation restricted to placing browser session.
- Bank transfer is a simulation, not a real payment gateway.

## Customer flow
```mermaid
flowchart TD
 A[Open StudyMart] --> B[Browse products]
 B --> C[Search/filter asynchronously]
 C --> D[View details]
 D --> E[Add to cart]
 E --> F[Checkout]
 F --> G{Signed in?}
 G -- No --> H[Enter guest details]
 G -- Yes --> I[Apply member price]
 H --> J[Optional coupon]
 I --> J
 J --> K[Validate coupon, stock and totals]
 K --> L[Create order and order items]
 L --> M[Reduce stock in transaction]
 M --> N[Order confirmation]
```

## Admin flow
```mermaid
flowchart TD
 A[Admin login] --> B[Dashboard]
 B --> C[Manage products]
 B --> D[Manage categories]
 B --> E[Manage coupons]
 B --> F[Manage orders]
 B --> G[Sales report]
```

## Screens and asynchronous interaction
Customer: home, product list/detail, cart, checkout, login and registration.
Admin: dashboard, product/category/coupon management, orders and reports.
products.php calls api_products.php with JavaScript Fetch API when search/category changes.
Bootstrap grid and responsive navigation support phone and desktop screens.

## Known limitations
Bank transfer is simulated; no email or shipping integration; no per-user coupon limit. Run the test plan on the team's XAMPP/MySQL setup before marking features verified.
