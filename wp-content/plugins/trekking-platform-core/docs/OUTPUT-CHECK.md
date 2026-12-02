> Historical upstream reference. For current TrekPress behavior and checks,
> use this plugin’s README.md and the repository docs/ directory.

# Plugin + Theme Output Check

Use this checklist every time you start a new trekking website.

## 1. Activation Check
1. Activate plugin: `Trekking Platform Core`.
2. Activate theme: `Trek Blank Shell`.
3. Open `Settings -> Permalinks`, click `Save Changes` once.

Expected:
- No PHP warnings/fatal errors.
- New admin menus visible under `Trek Framework`.

## 2. Core Structure Check
Open pages and verify these exist:
- Homepage
- Trek Listing
- Destination Page
- About
- Blog
- Contact
- Booking System

Expected:
- Homepage set as static front page.
- Blog page set as posts page.

## 3. Content Model Check
Create one Trek with:
- Duration, Price, Group Size
- Difficulty taxonomy
- Region taxonomy
- Season taxonomy
- Overview and itinerary rows
- Gallery images via media uploader

Expected:
- Save succeeds.
- Gallery preview works in admin.
- No validation or JS errors.

## 4. Frontend Template Check
Visit these URLs:
- `/` (front page)
- `/treks/` (archive)
- `/treks/{single-trek-slug}/` (single)

Expected:
- Bare theme structure renders without PHP warnings.
- Content is available for the new frontend design.

## 5. Relationship Check
Create one Departure and one FAQ.
- Link both to the Trek via `Linked Trek` meta box.

Expected:
- Linked Trek column visible in admin lists.
- Correct trek title appears in that column.

## 6. Capability Check
Create user with role `Trek Manager`.

Expected:
- User can manage framework CPTs.
- User cannot access admin-only settings unrelated to role.

## 7. Final QA Pass
- Confirm backend fields save correctly.
- Confirm custom frontend code can read the existing posts and meta.

If all checks pass, the site is ready for client content population and delivery.
