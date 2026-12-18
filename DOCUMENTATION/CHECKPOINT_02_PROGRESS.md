# CHECKPOINT 02 – PROGRESS NOTE

**Project:** StudyMart – E-Commerce Website for Office & School Supplies  
**Team:** Group 3  
**Class:** [011968116302] – Web Programming  
**Checkpoint:** 02 – Working Core Flow

## 1. Integrated in the current branch
- Database-backed product catalog and product detail page.
- Product search and category filtering through JavaScript Fetch API.
- Customer registration, login, logout and member/admin roles.
- Session-based guest/member cart and checkout.
- Optional member pricing when member_price is configured.
- Admin product, category, coupon, order and report pages.
- Order creation with stock validation and transaction handling.
- Coupon entry and server-side revalidation at checkout.
- SQL schema, sample catalog data, setup guide, requirements, ERD and test plan.

## 2. Problems / verification still required
- The source has not been executed against the team's actual XAMPP/MySQL installation in this environment.
- Apache web-root configuration must be checked because current links begin at the URL root.
- Test guest/member purchase paths, coupon eligibility, stock updates and admin permissions.
- Bank transfer is simulated only.
- The team must capture actual screenshots and test evidence.

## 3. Next tasks
1. Import DATABASE/studymart_db.sql into a clean test database.
2. Run every case in DOCUMENTATION/TEST_CASES.md and record PASS/FAIL with screenshots.
3. Verify mobile and desktop layouts.
4. Review the branch diff and resolve any integration conflicts.
5. Prepare the demonstration and submit the repository link and progress note.

## 4. Evidence policy
Only mark a test PASS after a team member has run it on the target environment. GitHub source integration alone is not proof of a successful runtime test.
