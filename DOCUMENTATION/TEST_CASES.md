# STUDYMART – CHECKPOINT 02 TEST CASES

| ID | Test | Steps | Expected result | Actual result |
|---|---|---|---|---|
| TC-01 | Product catalog | Open product list | Products load from database | To be tested by team |
| TC-02 | Async search | Type a product keyword | Results update without full reload | To be tested by team |
| TC-03 | Category filter | Select a category | Only matching products appear | To be tested by team |
| TC-04 | Product detail | Open a product | Name, description, price and stock appear | To be tested by team |
| TC-05 | Guest cart | Add, update and remove item | Cart reflects each change | To be tested by team |
| TC-06 | Guest checkout | Place order without login | Order is created; confirmation is session-restricted | To be tested by team |
| TC-07 | Member login | Register and sign in | Member session is created | To be tested by team |
| TC-08 | Member pricing | Set member_price and sign in as member | Member price is displayed | To be tested by team |
| TC-09 | Coupon success | Apply WELCOME10 with subtotal >= 50,000 VND | Discount is calculated and saved | To be tested by team |
| TC-10 | Coupon rejection | Use unknown/disabled/expired code or below minimum | Coupon is rejected; no discount | To be tested by team |
| TC-11 | Stock validation | Order more than available stock | Order is rejected; stock unchanged | To be tested by team |
| TC-12 | Admin product/category | Create, edit and delete test records | Changes persist in database | To be tested by team |
| TC-13 | Admin order | Change order through allowed statuses | Allowed status changes; invalid transition blocked | To be tested by team |
| TC-14 | Admin report | Complete a test COD order and open report | Completed-order revenue is summarized | To be tested by team |
| TC-15 | Responsive UI | Open pages on phone and desktop widths | Layout remains usable | To be tested by team |

**Important:** Do not change "To be tested by team" to PASS until the test has actually been run and evidence captured.
