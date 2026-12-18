# StudyMart V2 — Acceptance test cases
Run on XAMPP using the copied database, not the original. Record actual results and screenshots. All listed cases are **NOT RUN on XAMPP** at delivery; do not mark PASS without testing.

| ID | Actor | Procedure | Expected | Actual |
|---|---|---|---|---|
| TC01 | Admin | Import original export in studymart_v2 + upgrade_v2.sql | 8 tables; original DB untouched; existing products/admin remain | |
| TC02 | Guest | Open home and product list on desktop/mobile | Correct styling, images, no horizontal overflow | |
| TC03 | Guest | Search part of name; choose category | Only matching results | |
| TC04 | Guest | Min=10000 max=50000; sort price ascending; switch page | Prices in range, sorted, 12/page, count accurate | |
| TC05 | Member | Sign up with new email, try duplicate/malformed email | Valid accepted, bad/duplicate rejected | |
| TC06 | Member | Wrong/right password; logout; revisit protected account | Only valid login, logout then redirect | |
| TC07 | Member | Update profile, then checkout | Saved info shown and delivery fields prefilled | |
| TC08 | Member | Wrong current password, then valid change | Wrong rejected, new works, old fails | |
| TC09 | Member | View price before/after login | Member price if configured | |
| TC10 | Member | Save favorite, reopen list, remove | Persistent, no duplicate | |
| TC11 | Guest/Member | Add product, change quantity, remove | Cart/database prices and quantities correct | |
| TC12 | Member | Quantity exceeds stock at checkout | Rejected or capped; stock never negative | |
| TC13 | Member | Valid coupon vs invalid/expired/too small subtotal | Only valid reduces total | |
| TC14 | Member | Order COD; check database and stock | Order/items saved, stock reduced, unpaid | |
| TC15 | Admin | Confirm COD -> shipping -> completed | Completed and paid | |
| TC16 | Member | View order history and detail | Correct own totals, statuses | |
| TC17 | Other user | Try URL of another user's order | 404 or redirect, no data | |
| TC18 | Member | Review completed purchased item; edit; try unpurchased | One valid review, other denied | |
| TC19 | Member | Bank demo checkout | QR code payload SMDEMO:order_id, displays amount and unpaid | |
| TC20 | Admin | Try shipping unpaid bank; mark paid and ship | Unpaid blocked; paid allowed | |
| TC21 | Admin | Cancel eligible unpaid order twice | Restore stock exactly once | |
| TC22 | Guest | Guest checkout then open confirmation in incognito | Guest order saved, other session denied | |
| TC23 | Member | Direct URL admin/index.php, customers.php | Not authorized | |
| TC24 | Admin | Add/edit product, image valid; upload renamed non-image | Valid works, invalid rejected | |
| TC25 | Admin | Import sample CSV, duplicate, invalid row | Valid inserted, duplicate skipped, invalid no insertion | |
| TC26 | Admin | Search customer and customer order list | Correct authorized records, no password hash displayed | |
| TC27 | Admin | Verify report totals/chart vs completed paid orders | Accurate under creation-date grouping | |
| TC28 | Any | Submit POST without CSRF token (DevTools) | 403, no mutation | |
| TC29 | Member | Review contains HTML as text | Text escaped, no execution | |
| TC30 | Guest | Try direct access to DATABASE/upgrade_v2.sql and config | Apache 403 | |
| TC31 | Admin | Check V1 after V2 edits | V1 product and DB unchanged | |

## Static checks performed by builder
- Source and SQL schema reviewed, original table column types matched for added tables.
- PHP lexical delimiter check (not PHP interpreter lint).
- Inventory of POST form tokens; JavaScript syntax checked with Node.
- QR matrix compared to independent ReportLab QR encoder for a test payload.
- ZIP integrity and image inventory checked. PHP/MySQL end-to-end testing not performed here.
