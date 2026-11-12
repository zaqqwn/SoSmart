# SoSmart — Complete System Context

Last consolidated: **12 October 2026**
Current phase: **CSP650 development**  
Current verified result (12 November 2026): **327 tests, 1,652 assertions, all passing; 69 routes
(`route:list --except-vendor`)**

This is the single authoritative project context for **SoSmart — Student Marketplace with Urgent
Request System**. Read this file before changing the system. When implementation changes,
update the affected section here in the same unit of work.

**Renamed 12 November 2026.** The project was called SMEB/SMEBS (Student Marketplace with
Emergency Broadcast System) until then. “Emergency” overstated a feature that is a short, timed
request to matching sellers, so the system became SoSmart and the feature became the **Urgent
Request**. Code, routes, database (`urgent_requests`, `orders.urgent_request_id`), databases
(`sosmart`, `sosmart_testing`), host (`sosmart.test`), docs and diagrams all use the new names.
Names of things that existed only before the rename (old migration files, deleted classes such as
`BroadcastResponse`, the dropped `broadcast_responses` table) are kept as they were, because they
record history.

The current code and migrations are authoritative for executable details. Files in `docs/`
that predate implementation are design references, try to make the system look as similar as the web-prototype.

---

## 1. Project purpose and scope

SoSmart is a UiTM Final Year Project: CSP600 proposal completed, CSP650 development in progress.
It is a peer-to-peer campus marketplace where students:

- register using a UiTM student email and verify it by OTP;
- publish services or goods;
- order directly from another student;
- pay the seller using the seller's DuitNow QR and upload a private receipt;
- track delivery and review a completed order; and
- use the flagship Urgent Request flow for urgent category-based requests.

The platform **does not process or hold money**. It is not an escrow service. The seller checks
their own banking app and manually verifies whether a transfer arrived.

### Scope boundary

The submitted proposal controls scope. Do not add AI matching, computer vision, escrow,
in-app chat, a shopping cart, or another unapproved feature without flagging it for supervisor
approval first.

---

## 2. Working agreement

The developer is a beginner and must defend every decision in an oral viva. These rules are
non-negotiable:

1. **Explain before and while building.** Do not silently generate a large feature. Explain
   material decisions and give a one-sentence viva justification.
2. **Build incrementally.** Work one feature, controller, migration, or screen at a time.
3. **Be direct.** Point out weak or incorrect designs with the reason; do not flatter or hedge.
4. **Do not expand scope silently.** Distinguish a prototype idea from an approved feature.
5. **Test every flow change.** Add focused tests, then run the complete MySQL-backed suite.
   Never describe a changed flow as complete while tests fail or cannot run.
6. **Report every completed unit in the same shape:**
   - inputs/scenarios tested and their actual results;
   - files created or changed; and
   - the recommended next move.
7. **Preserve existing work.** The worktree may contain user changes. Do not reset, discard,
   or overwrite unrelated changes.

Documentation-only changes do not require the database test suite. Any change affecting
registration, authorization, ordering, payment, statuses, urgent requests, or another system flow
does require focused tests and the full suite.

---

## 3. Technology and environment

| Area | Current choice |
|---|---|
| Framework | Laravel 13.34.0 |
| Language | PHP 8.3.30 |
| Database | MySQL 8.4.3 through Laragon |
| Server | Laragon on Windows |
| Views | Blade (`.blade.php`) |
| Front end | Plain CSS and vanilla JavaScript |
| Tests | PHPUnit 12, using MySQL database `sosmart_testing` |
| Timezone | `Asia/Kuala_Lumpur`; database `+08:00` |
| Admin | Custom Blade controllers and views; no separate admin framework |
| Push | `minishlink/web-push` installed; Android Chrome setup and queued new-urgent-request delivery built; real phone delivery test pending |

The proposal mentioned Laravel 11. Development uses Laravel 13 because Laravel 11 had passed
its security-support window. This change has been flagged for supervisor awareness.

### Front-end rules

- No Tailwind, Alpine.js, SPA framework, Vite, `package.json`, or JavaScript build step.
- Keep code readable to someone from a Java Servlet/JSP/plain-CSS background.
- Use semantic CSS class names, `:root` variables, and vanilla `addEventListener`.
- Controller validation stays inline with `$request->validate()` unless explicitly reconsidered.
- Use `// --- SECTION ---` comments to divide long files.
- Blade partials are the equivalent of JSP includes; reuse them instead of repeating markup.
- Local CSS/JS URLs use `filemtime(public_path(...))` so browsers fetch changed assets.
- Lucide SVG icons are bundled in Blade partials; licences are in `public/licenses/lucide.txt`.

### Commands

PHP is not on the system PATH. In PowerShell:

```powershell
$env:Path = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;$env:Path"
php artisan test
```

Tests must use MySQL, not SQLite. The schema uses MySQL-specific interval defaults and a
generated column. `phpunit.xml` points to `sosmart_testing` and uses the array mail driver.

Do not run `php artisan migrate:fresh --seed` on an existing database unless a full reset is
explicitly requested: it deletes all records. `php artisan storage:link` must exist for public
listing images and QR codes. Payment receipts are private and never use that public link.

### Environment safety

- Local ngrok phone testing uses `php artisan serve --host=127.0.0.1 --port=8000`
  and `ngrok http 8000`. Laravel trusts `X-Forwarded-Proto` only from loopback
  (`127.0.0.1`, `::1`) so HTTPS tunnels generate HTTPS asset and form URLs while
  direct local HTTP still works. Other deployment proxies need explicit configuration.
- Laragon's virtual host DocumentRoot must point to `public/`, never the project root, or `.env`
  can be exposed.
- Keep `APP_TIMEZONE=Asia/Kuala_Lumpur`, `DB_TIMEZONE=+08:00`, and `config/app.php` reading the
  environment value. Removing one reintroduces an eight-hour timestamp drift.
- Gmail SMTP values exist in `.env`; never print credentials. This context confirms configuration,
  not that a live OTP was sent in the latest test run.

---

## 4. Code and visual style

### Stylesheet ownership

| File | Responsibility |
|---|---|
| `main.css` | reset, colour variables, wrappers, buttons, forms; loaded by both layouts |
| `header.css` | top bar, navigation links, user controls; loaded by both layouts |
| `components.css` | shared signed-in page furniture: headings, tabs, empty states, detail grids, panels, pagination, badge shapes |
| `app-nav.css` | details unique to the signed-in shell and flash messages |
| `admin.css`, `auth.css`, `urgent_requests.css`, `home.css`, `listings.css`, `orders.css`, `payments.css`, `profile.css`, `selling.css` | styles unique to one screen family (`notifications.css` was deleted with the inbox; push-setting styles moved to `profile.css`) |

If two signed-in screens need a rule, move it to `components.css`; if guest and signed-in pages
both need it, move it to `main.css`. Never load another screen's stylesheet merely to borrow a
class. Shared component **shape** belongs in shared CSS; status-specific colours belong to the
screen family that owns those statuses.

Layout widths are deliberately separate:

- `.wrapper-wide`: 1400px header/footer chrome;
- `.wrapper`: 1000px guest reading content, overridden to a 1200px prototype shell in `.app-page`;
- `.wrapper-medium`: 720px by default and 900px for signed-in forms; and
- Buyer Home's service feed: 1200px to fit the persistent category rail and three cards.

### Visual language

The “Manis” direction, chosen on 11 November 2026 with the supervisor's approval; the full
brief and token sheet are in `docs/design-brief.md` and the three candidate directions in
`docs/design-directions.html`. Rule of the design: the app is calm, and the Urgent Request
is the only loud thing.

- Purple `--pri #4b2a86` for actions, links, prices and the active tab
- Peach `--warm #ffe3d1` for picture panels, "your move" and avatars
- Pink-red `--urgent #e8274b` for the Urgent Request **only**
- White pages, cards told apart by a `--line` border, not shadows; `--r` 26px cards, pill buttons
- Baloo 2 (headings) and Figtree (text)
- The older token names (`--forest`, `--gold`, `--cream` …) remain in `main.css` as aliases of
  the new tokens so untouched stylesheets keep working; new rules use the new names
- The logo was recoloured in place (`public/images/sosmart-logo.png`); the green original is kept as
  `docs/moodboard/sosmart-logo-original-green.png`
- On phones (≤760px) the main navigation is a fixed bottom tab bar (Home, My orders, Urgent request
  raised in the middle, Selling, Profile); desktop keeps the top bar. `.app-page` gets bottom
  padding so the bar never covers a button.
- Use icons, active navigation, restrained shadows, and contextual background tints. The result
  should be neither maximalist nor bare. (The separate area label line above each page was
  removed on 2 November 2026: the active navigation item already names the area.)
- Colour must not be the only status signal; keep text labels and accessible attributes.
- Message colours have one job each (2 November 2026, UI clean-up Phase 1): green = it worked,
  red = the action did not happen and the text says what to do now, amber = something is waiting
  for you. Refusals never use amber, because amber also marks Urgent Request and Selling.
- Every message box comes from `partials/alert` (type, optional title, message, optional `flash`).
  `partials/flash-messages` prints the session `status` (green, “Done”) and `problem` (red,
  “Couldn’t do that”) in the signed-in, admin and login layouts. Flash boxes have a close button
  that is printed `hidden` and revealed by `public/js/alerts.js`, so it never appears without
  JavaScript. In-page notices (rejected receipt, expired code, missing QR) cannot be closed
  because they describe current state. Styles live in `main.css` under MESSAGE BOXES.
- A message that follows a redirect must not say “Reload”: the redirect has already reloaded the
  page. Say what to check or do instead.
- Form errors (UI clean-up Phase 2): each error prints directly under its input, before any grey
  hint, with a CSS-drawn “!” icon (`.error-msg.show::before`, so live JS messages get it too). An
  errored box has a doubled red border and keeps a red focus outline. Radio-card groups (urgent request
  category, listing pricing mode, review stars) take `has-error` on their fieldset and outline every
  card red until one is chosen (`:has(input:checked)`).
- Long forms (register, profile details, listing create/edit, urgent request create) start with
  `partials/error-summary`, given the error keys that form owns so other forms' errors on the same
  page never leak in. Links point at `#key` with dots as underscores (`options.0.name` →
  `#options_0_name`); a radio group's first radio carries the group id.
- `public/js/form-errors.js` (all three layouts) focuses the summary on load, or else scrolls to
  and focuses the first field with a server error, because a redirect always reopens a page at the
  top. It leaves the page alone when the password dialog reopens itself (`dialog[data-open]`).
- Whose move it is (UI clean-up Phase 3): on Incoming orders and My orders a row the reader must
  act on has a 5px amber left edge (`needs-action`) and an amber “Your move: …” line; a row waiting
  on the other person stays white with a grey “Waiting for …” line (`partials/order-turn`). The
  order pages' next-step panel turns amber (`is-yours`) on both sides. These styles live in
  `orders.css`, which both order families load.
- Order status badges name the stage only, so none is amber (Accepted is now light green).
  `partials/order-status` takes `viewer`: a seller sees a pending order as “New order”, a buyer as
  “Waiting for seller”. A buyer's pending row prints no turn line because its badge says it.
- The Selling area background is a quiet warm neutral (`#f5f1e7`), not amber, so the amber
  action markers stand out on its pages.
- Page tops (UI clean-up Phase 4): every signed-in page reads header → sub-navigation (if any) →
  message → page heading → content. `--page-top` (28px, 20px at ≤640px, in `main.css`) is the gap
  before the first item, used by `.browse-header`, `.back-link`, `.selling-header`,
  `.urgent-request-hero`, `.marketplace-shell`, `.listing-breadcrumb` and `.subnav`.
- Sub-navigation appears only on an area's list pages (My listings / Incoming orders; My
  requests / Available work). Pages put `partials/selling-nav` or `partials/urgent-request-nav` in
  `@section('subnav')` and `layouts/app` prints it under the header. It is drawn as underlined
  tabs (`.subnav` in `components.css`, amber `.subnav-urgent-request`) so it never looks like the
  filter pills; the current tab carries `aria-current="page"`. Detail pages use their back link
  instead. The listings page heading is “My listings” to match its tab.
- Phone width (checked at 390px and 360px): below 460px the main navigation hides its icons and
  shares the row equally so all four items fit; below 560px an order row's badge and price drop
  to their own line under the title.
- Signed-in Buyer/Seller pages use the prototype's 1200px shell rather than leaving a narrow
  1000px strip in the middle of a desktop screen. Admin keeps its sidebar flush left and lets the
  content column consume all remaining width; CSS Grid already supplies the sidebar offset.

### Current prototype alignment

- Auth screens 01 Login, 02 Register, and 03 OTP Verification are accepted as they are.
- Buyer 04 Home — Service Feed is implemented from `docs/web-prototype.html`: Home navigation,
  desktop category rail, responsive horizontal category row, “Available now” feed, seller-aware
  search, category-labelled listing media, seller initials, ratings, and price cards.
- The in-app Notifications inbox (old UC05) was **removed on 27 October 2026** with the bell link,
  unread badge and `notifications` table. The phone-notification (Web Push) setting now sits in
  the Profile page's Selling panel, shown to sellers only.
- The shared guest, signed-in and Admin headers use the combined marketplace/urgent request image mark
  with the “SoSmart” name on its right. The signed-in brand returns to `/browse`.
- The Urgent Request panel links to the working UC14 five-minute request form. Urgent request
  screens use stronger amber styling and a dedicated navigation item.
- Prototype-only Lowest price / Highest rated controls were omitted because their behaviour has
  not been designed or tested. A visual mock-up is not permission to invent a live feature.
- Buyer 05 Listing Detail now follows the prototype with a category breadcrumb, large listing
  media, availability/rating pills, description, latest three visible seller reviews and a sticky
  price/seller/order panel. Own, paused and unavailable states replace the form with an accurate
  contextual notice. Removed reviews never appear or contribute to the derived rating.
- The next prototype screen is **Buyer 06 Confirm Order**, but the prototype adds a separate
  confirmation step while the implemented UC07 currently creates the pending order from Buyer 05.
  Treat that as a flow decision, not a CSS-only change, before implementing it.
- UC17–UC19 use a separate desktop administration layout with a sidebar, dashboard, account and
  marketplace tools, and read-only transaction monitoring. It is built in readable Blade/plain
  CSS rather than Filament, which would reintroduce the Tailwind/build stack this project
  deliberately removed.

### Front-end traps already fixed

| Trap | Required protection |
|---|---|
| Uploaded image escapes its thumbnail because of intrinsic minimum size | Keep `img { display:block; max-width:100%; min-width:0; min-height:0 }` in `main.css` |
| Reset moves modal `<dialog>` to the top-left | Keep `dialog { margin:auto }` |
| Blade prints `@if` literally when written directly after a word | Start directives after whitespace/newline |
| Badge shape exists only in a page-specific stylesheet | Keep shared shape in `components.css`; load the correct status colour stylesheet |
| Changed CSS appears unchanged in the browser cache | Keep file-modification query versions on local assets |

---

## 5. Finalised database design

There are **12 domain tables** (the `notifications` table was dropped on 27 October 2026 by
`2026_10_27_000002_drop_notifications_table`, and `broadcast_responses` on 12 November 2026 by
`2026_11_12_000001_replace_broadcast_offers_with_direct_accept`). Laravel also maintains infrastructure tables such as `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, and `sessions`.
Migrations are authoritative for types and constraints.

Web Push delivery infrastructure adds `push_subscriptions`: `id`, `user_id` (FK to users,
CASCADE), `endpoint`, unique SHA-256 `endpoint_hash`, `public_key`, `auth_token`, and
`subscribed_at`. One user may have multiple browser subscriptions; one endpoint may belong
to only one user. `User::pushSubscriptions()` supplies ownership. Subscription endpoint/key
fields are hidden from model serialization. The development migration has run (batch 2).
`config/webpush.php` reads VAPID values from `.env`; only the public key may reach a browser.

### Web Push setup (incremental implementation)

- The Profile page's Selling panel (sellers only) includes Enable, Disable on this device, and
  Show a test notification. Permission is requested only by an explicit click. Insecure/unsupported/blocked/error states
  have explanatory text; a failed subscription save never reports successful registration.
- Three POST routes under `/notifications/push/` (path kept for the tested push code; there is no
  inbox page) require authenticated active accounts, web CSRF
  protection and rate limits. Ownership comes from the authenticated user. Existing endpoints
  owned by another account return 409 rather than transferring ownership; the browser can
  unsubscribe and then explicitly enable a fresh subscription for the new account.
- This first endpoint validator permits only HTTPS Google FCM `/fcm/send/` or `/wp/` endpoints
  for Android Chrome. Ports, userinfo, query strings, fragments and other hosts are rejected.
  Browser keys require base64url encoding, correct byte lengths and the uncompressed P-256 prefix.
- An encrypted HttpOnly cookie remembers this browser's subscription ID. Explicit logout or
  inactive-account ejection deletes only the signed-in owner's matching subscription; other
  devices remain registered. Sending rechecks account eligibility; session
  expiry by itself does not currently delete a subscription.
- `public/service-worker.js` has no fetch handler and does not cache private pages. Push events
  show generic text and clicks open the same-origin Available work page (`/urgent-requests/available`),
  ignoring payload-supplied URLs.
- Show a test notification checks local phone display only. It does not contact the push service.
  User confirmed the local test appears on the Xiaomi, including when switching to the home screen.
- New urgent request posting queues one `SendUrgentRequestPush` job per originally matched subscribed
  device, after saving the request. Jobs use the database connection and the
  `webpush` queue, with after-commit dispatch. Queueing failure preserves the request and
  logs only the urgent request ID. Start delivery with
  `php artisan queue:work database --queue=webpush --sleep=1 --tries=3 --timeout=30`.
  Keep this terminal running alongside the web server and ngrok; restart the worker after code changes.
- Each attempt reloads the subscription and urgent request, verifies unchanged recipient ownership
  and seller eligibility. Expired/closed (already accepted) urgent requests
  and deleted subscriptions are skipped. Push retention TTL is bounded by the remaining five-minute
  response window. HTTP 404/410 removes that subscription, while network errors, 429 and 5xx retry
  up to three attempts with 10/30-second backoff. Other rejection statuses are logged without
  endpoints or keys. The sender revalidates endpoint/key data and uses bounded HTTP timeouts.
- Push payloads contain no buyer details; the worker displays a generic SoSmart update and opens
  the protected Available work page. A successful push-service response is not proof of phone
  display. User reports queued notifications appear when Chrome is reopened on the Xiaomi,
  but not while it is backgrounded; background delivery is not yet verified. Phone battery/data
  restrictions are a troubleshooting hypothesis, not a confirmed cause. A "seller accepted" push
  to the buyer, and live page badge/list updates, are not implemented.

### Class Table Inheritance

```text
users ──┬── students ──┬── buyers
        │              └── sellers      {overlapping}
        └── admins                      {disjoint from students}
```

Every child shares its parent's primary-key value:

```text
users.id = students.student_id = buyers.buyer_id = sellers.seller_id
users.id = admins.admin_id
```

Registration creates `users`, `students`, and `buyers` together. Uploading a DuitNow QR from
UC04 creates the `sellers` row. Admins have no `students` row, so they cannot buy or sell.
A student may be both Buyer and Seller; the specialization is overlapping.

### Tables and columns

| Table | Final columns |
|---|---|
| `users` | `id` PK; `name`; `email` UNIQUE; `email_verified_at` NULL; `password`; `role` enum(student,admin) default student; `account_status` enum(unverified,verified,suspended) default unverified; `remember_token` NULL |
| `students` | `student_id` PK/FK → users CASCADE; `matric_no` VARCHAR(15) UNIQUE |
| `buyers` | `buyer_id` PK/FK → students.student_id CASCADE; `default_delivery_location` NULL; `delivery_notes` NULL |
| `sellers` | `seller_id` PK/FK → students.student_id CASCADE; `qr_code_path` NULL; `is_available` BOOLEAN default true |
| `admins` | `admin_id` PK/FK → users CASCADE; `staff_id` VARCHAR(50) UNIQUE |
| `categories` | `id` PK; `name` VARCHAR(100); `slug` VARCHAR(100) UNIQUE; `icon` VARCHAR(50) NULL; `type` enum(service,product) default service |
| `listings` | `id` PK; `seller_id` FK → sellers CASCADE; `category_id` FK → categories RESTRICT; `title` VARCHAR(150); `description`; `price` DECIMAL(8,2); `price_unit` VARCHAR(30) NULL; `image_path` NULL; `availability_status` enum(available,unavailable) default available; `moderation_status` enum(visible,removed) default visible; `deleted_at` TIMESTAMP NULL (seller soft delete) |
| `listing_options` | `id` PK; `listing_id` FK → listings CASCADE; `name` VARCHAR(100); `price` DECIMAL(8,2); UNIQUE(`listing_id`, `name`) |
| `urgent_requests` | `id` PK; `buyer_id` FK → buyers CASCADE; `category_id` FK → categories RESTRICT; `description` NULL; `compensation` DECIMAL(8,2) NULL in the schema but required by the application since 12 November 2026 (the buyer's fixed price; older rows may be NULL); `status` enum(active,closed,expired) default active, where closed = a seller accepted; `expires_at` default NOW()+5 minutes |
| `orders` | `id` PK; `buyer_id` FK → buyers RESTRICT; `seller_id` FK → sellers RESTRICT; `listing_id` FK NULL RESTRICT; `urgent_request_id` FK NULL UNIQUE RESTRICT; `quantity` default 1; `agreed_price` DECIMAL(8,2); `selected_option` VARCHAR(100) NULL; `notes` NULL; `status` enum(pending,accepted,in_progress,delivered,completed,cancelled) default pending; `order_date` default NOW(); `delivered_at` NULL |
| `payments` | `id` PK; `order_id` FK UNIQUE CASCADE; `receipt_path`; `status` enum(pending,verified,rejected) default pending; `verified_at` NULL; **no amount** |
| `reviews` | `id` PK; `order_id` FK UNIQUE CASCADE; `rating` TINYINT; `review_text` NULL; `review_date` default NOW(); `moderation_status` enum(visible,removed) default visible |

The application does not offer “Keep me logged in,” although Laravel's nullable
`remember_token` column remains in the users migration as framework infrastructure.

### Database rules that must not be removed

1. An order has exactly one source:
   `CHECK ((listing_id IS NULL) <> (urgent_request_id IS NULL))`.
2. `reviews.rating` is constrained to 1–5.
3. `reviews.order_id` is UNIQUE: one review per order.
4. `payments.order_id` is UNIQUE: Order → Payment is one-to-one.
5. `orders.urgent_request_id` is UNIQUE: one urgent request becomes at most one order. MySQL
   allows many NULLs in a UNIQUE column, so listing orders are unaffected. This backs up the
   row lock in `UrgentRequest::acceptBy()`.
6. `listing_options` has UNIQUE(`listing_id`, `name`): one listing cannot repeat a buyer-choice
   label. MySQL's normal case-insensitive collation and matching validation reject case-only copies.

Delete behaviour expresses UML ownership:

- **CASCADE = composition:** dependent subtype rows, listing options, payments, and reviews disappear
  with their parent.
- **RESTRICT = aggregation/history protection:** a referenced category, listing, buyer, seller,
  or urgent request cannot be deleted while an order needs it.
- **Soft delete = seller withdrawal:** a seller's Delete stamps `listings.deleted_at` instead of
  removing the row, so it is allowed even when orders exist. Laravel `SoftDeletes` hides the row
  from Browse, detail, ordering, the seller's list, urgent request matching and the admin directory;
  `Order::listing()` and `Category::listings()` use `withTrashed()` so orders keep their record
  and a category used only by deleted listings stays protected.

### Deliberately derived, never stored

| Value | Source | Reason |
|---|---|---|
| Seller rating | average reviews through the seller's orders | a stored rating would drift from its reviews |
| Accepted urgent request seller | response where `status='accepted'` | no duplicate `urgent_requests.accepted_by` state |
| Order total | `quantity × agreed_price` via `bcmul` | exact and already derivable |
| Payment amount | order total | buyer never types an amount into SoSmart |

### Timestamps

Domain models have `public $timestamps = false`; do not add generic Eloquent
`created_at`/`updated_at` columns (the only table that had them, `notifications`, was dropped).
Meaningful times have explicit names: `email_verified_at`, `order_date`, `delivered_at`,
`verified_at`, `review_date`, `expires_at`, and the listing tombstone `deleted_at`.

---

## 6. Core flows and state rules

### Registration, OTP, and login

- Registration normalizes email to lowercase.
- Name: letters/marks/spaces and selected name punctuation; no digits.
- Matric number: exactly 10 digits at validation time and unique.
- Email: valid, unique, and ends with `@student.uitm.edu.my`.
- Password: at least eight characters with at least one letter and one number; confirmation must match.
- Registration creates user + student + buyer atomically.
- OTP is six digits, generated with `random_int`, stored hashed in cache for 10 minutes, and
  destroyed after success or five wrong attempts.
- Successful OTP verification redirects to login with “Account verified. You may log in.”;
  it does not auto-login.
- Login uses no remember-me option, regenerates the session ID, blocks suspended accounts,
  and redirects unverified accounts back to OTP.
- `EnsureAccountIsActive` rechecks account status on every protected request, so a suspended
  current session is removed on its next request.
- Successful login redirects students to `/browse` and administrators to the dashboard at `/admin`.

### User account administration (UC17)

- The `/admin` area requires authenticated, active and Admin middleware. Student accounts receive
  403 even if they guess a URL.
- The directory searches name, email, matric number or staff ID and filters by verified,
  unverified or suspended status. Array-shaped and unknown filters safely fall back.
- The account directory paginates at 10 rows and retains search/status filters across pages.
- An administrator may inspect identity, Buyer/Seller subtypes and summary marketplace activity.
  No `last_active_at` is displayed because the schema does not store it.
- Valid Student transitions are `unverified → verified`, `verified → suspended`, and
  `suspended → verified`. Each transition locks and reloads the account before saving.
- Administrative verification sets both `account_status` and `email_verified_at`; reinstatement
  restores Verified status. Suspension preserves transaction history and ends an existing
  student's session on its next protected request through `EnsureAccountIsActive`.
- Admin accounts cannot be changed through UC17, preventing self-suspension or one administrator
  disabling another. Add User and identity editing are outside this use case.

### Marketplace content moderation (UC18)

- The Admin workspace has separate Listings, Categories and Reviews screens with search/filter
  controls and themed confirmation dialogs. Students receive 403 for every UC18 route.
- The listing directory paginates at 10 rows and retains search/category/status filters.
- Removing a listing is a reversible moderation tombstone: `moderation_status=removed`. The row,
  uploaded image and existing orders remain for history, but Browse, direct listing detail, new
  orders and urgent-request category matching all exclude it.
- Seller availability and admin moderation are separate facts. Restoring a listing never changes
  `availability_status`; a listing paused by its seller stays paused. A seller cannot edit,
  republish or delete a listing while an administrator has removed it. Seller-deleted
  (soft-deleted) listings no longer appear in the admin listing directory; an admin order detail
  shows their title with “(deleted by seller)” instead of a link.
- Removing a review is also a reversible tombstone. Student order pages hide its stars and text,
  seller rating/count calculations exclude it, and the original row remains linked to the order.
  This preserves UNIQUE(`order_id`), so moderation cannot be exploited to submit a replacement.
- Admins can create and edit categories. The slug is generated on creation and deliberately stays
  stable after a rename so old URLs do not break. Only the approved local icon keys are accepted.
- A category can be deleted only when it has no listings and no urgent requests. The controller checks
  both relationships and the database RESTRICT foreign keys remain the final race-condition guard.
- Listing/review status transitions lock and reload the row. Repeating a stale Remove or Restore
  action is refused without overwriting the current state.

### Transaction monitoring (UC19)

- The Admin dashboard at `/admin` shows Student, available-listing, order, non-cancelled order-value,
  verified-payment and live-urgent-request KPIs plus recent order and urgent request activity.
- “Order value” is an oversight metric calculated exactly from `quantity × agreed_price`; it is
  explicitly not platform revenue because SoSmart never processes or holds the students' money.
- Orders and payments can be searched by order ID or participant identity and filtered by order
  status, payment status and listing/urgent request source. Admin can inspect the source, participants,
  timeline, review and privately stored receipt, but cannot change transaction state.
- Urgent request monitoring distinguishes a stored `active` value from an effectively expired request,
  so a request past `expires_at` is reported correctly before the scheduled cleanup job exists.
- Admin sees each request's buyer price and, once accepted, the accepting seller and linked order.
  There is no Admin close/accept action; buyer and seller lifecycle authority remains unchanged.
- Every UC19 route remains behind authenticated, active-account and Admin middleware. Numeric IDs,
  malformed filters and empty result states are covered by feature tests.

### Manage Product and Service (seller listings)

- Full CRUD for the seller's own listings: Create (New listing), View (Selling list), Edit, and
  Delete. Pause/Resume is part of Edit: the Availability panel on the edit page posts to
  `selling.toggle`; the Selling list shows only Edit and Delete.
- Delete is a soft delete (`deleted_at`) confirmed in the themed danger dialog. It works even
  when orders exist, keeps the photo for order history, and cannot be undone by the seller. A
  deleted listing returns 404 for edit/toggle/delete/detail/order and no longer matches
  urgent requests. An admin-removed listing still cannot be deleted by the seller.
- All writes load through `$seller->listings()`, so another seller's listing returns 404.

### Normal order lifecycle

```text
pending ──seller accepts──> accepted
accepted ──buyer uploads receipt; seller verifies──> in_progress
in_progress ──seller marks delivered──> delivered
delivered ──buyer confirms received──> completed

pending/accepted ──buyer cancels before verified payment──> cancelled
pending ──seller declines──> cancelled
```

- `agreed_price` and seller are snapshotted from the listing, never accepted from request input.
- A listing may instead contain 2–10 seller-defined named choices. Its `price` is atomically kept
  at the cheapest choice for “From” displays. The buyer must select an option; checkout resolves
  the current option through that listing and snapshots both its name and price on the order.
  Later seller edits therefore cannot rewrite historical order wording or value. Single-price
  listings and older open forms continue through the original path unchanged.
- Payment must be verified before `in_progress`; there is no separate Start button.
- Once payment is verified, cancellation is refused.
- After acceptance, seller cancellation is deliberately not supported; exceptional cases are
  handled personally outside the system to keep the normal flow simple.
- Seller marks Delivered; buyer marks Received. The agreed 60-minute automatic completion is
  designed but its scheduled job is not built, so current screens correctly require manual buyer
  confirmation.
- UC10 permits the owning buyer to leave one final 1–5 star review only after completion. Written
  text is optional and limited to 1,000 characters. The buyer order page owns the form; both buyer
  and seller order details show the submitted read-only review.
- Review creation locks and reloads the order, so a stale/double submission cannot replace the
  first review. The database UNIQUE(`order_id`) and rating CHECK remain the final integrity layer.
- Admin-removed reviews remain the order's final review but are hidden from students and excluded
  from the seller's derived rating until restored.
- Listing detail shows the latest three visible reviews earned by that seller across completed
  orders. Reviewer text is escaped, and the aggregate count/rating uses the same visible relation.

### Payment review (UC13)

- The seller checks the uploaded receipt against their own banking account.
- Verify Payment atomically marks the payment verified and moves the order to `in_progress`.
- Reject Receipt leaves the order `accepted` and allows the buyer to upload a replacement.
- Both actions use the shared themed dialog component. Verification uses the forest treatment;
  rejection uses a restrained danger treatment. Neither uses the browser's default popup.
- A screenshot is evidence for review, not proof that money settled; the seller's bank remains
  the source of truth.

### Selling action badge

The gold Selling count includes each order once when it is:

- `pending` and awaiting accept/decline;
- `accepted` with a pending receipt awaiting review; or
- `in_progress` awaiting delivery.

It excludes orders waiting on the buyer. It refreshes on navigation/reload, not live push.
Verifying can leave the count unchanged because the same order then requires delivery.
This is an action count. (There is no unread-notification count since the inbox was removed.)

### Buyer open-order badge

The My orders navigation item shows the number of the signed-in buyer's open orders: `pending`,
`accepted`, `in_progress`, and `delivered`. Completed and cancelled orders are closed outcomes,
so they do not inflate this count. The badge uses the same visual component as the Selling count,
but the two queries and meanings remain separate.

`Order::needsBuyerAction()` (accepted with no receipt or a rejected one; delivered) marks the
buyer's own move on My orders and the buyer order page. It is display only and deliberately does
not change the open-order badge.

Buyer order-list rows show the listing photo on the left. A photo-less listing or a
urgent-request-derived order uses its category icon in the same thumbnail space, so every filter has
a consistent visual anchor.

### Notifications (inbox removed 27 October 2026)

- There is no in-app notification inbox, bell link or unread badge; `/notifications` returns 404.
  `NotificationController`, the three `App\Notifications` classes, the Notifiable trait on `User`
  and the `notifications` table were removed. No notification records are stored.
- Each party learns about an event where they already work: matching sellers see a new request in
  **Available work** (and its navigation count), buyers see who accepted on their **request page**,
  and the accepting seller lands on the generated order (also in **Incoming orders**).
- The only notification setting is Web Push for new matching urgent requests, in the Profile
  page's Selling panel (sellers only). Tapping a push alert opens Available work.

### Urgent Request design

Changed on 12 November 2026 (developer's decision, to be reported to the supervisor): the
sealed-offer round was removed. The flow is now **buyer posts a request with a price → first
matching seller accepts that price → order created**. Sellers no longer send prices, and the
buyer no longer compares and chooses offers.

- Buyer must choose a category **and a price** (`compensation`, chips RM3/5/10/Other). The
  description is optional. Sellers accept the price as it is; there is no counter-offer.
- Every urgent request expires after five minutes at database level.
- UC12/UC13 provide the buyer's own Active/Accepted/Expired list, creation form, detail page and
  live countdown. Stored `closed` is shown to the buyer as “Accepted”. The browser never supplies
  owner, status or expiry.
- Queries treat `expires_at` as truth even before a scheduled job updates status.
- Targets are verified sellers who:
  - enabled `sellers.is_available`;
  - are not the buyer; and
  - have an available listing in that category.
- `sellers.is_available` controls urgent requests only. It never hides ordinary listings.
- Posting lists the request in every matching seller's Available work feed; matching subscribed
  devices also receive queued best-effort Web Push alerts when the `webpush` worker is running.
- A seller cannot accept their own urgent request.
- UC19 is the seller-only Available work feed: each live matching request shows “Buyer pays
  RMx” and one **Accept** button, which opens a confirm dialog (“Accept for RMx?”). The feed and
  the POST `/urgent-requests/{id}/accept` use the same matching rule, so guessing a URL cannot bypass
  eligibility: an own or non-matching request is a 404.
- UC20 Accept Request (`UrgentRequest::acceptBy()`) locks the urgent request row, then refuses a request
  that is already closed (“Another seller has already accepted this request.”), expired (“This
  request has expired.”), the seller's own, or without a price. Otherwise it closes the urgent request
  and creates one order at `accepted` with `agreed_price` = the buyer's price and quantity `1`.
  First seller wins: a second seller who taps at the same moment waits on the lock and then gets
  the “already accepted” message. UNIQUE(`orders.urgent_request_id`) is the database backstop.
- The order starts at `accepted` because both sides already agreed (buyer named the price,
  seller accepted it); the next step is the buyer paying. Seller, price, source, status and
  quantity never come from form input.
- The accepting seller is redirected to the new order; the buyer's request page shows
  “{Seller} accepted · Order #n for RMx” with a View order button.
- The Urgent request navigation count is the number of live matching requests (accepted ones close,
  so they drop out).
- An unaccepted request simply expires; the buyer can post again.
- Five-minute status-expiry automation still needs a scheduled job.

---

## 7. Security and integrity patterns

Apply these consistently in new controllers:

- **Load through the owner's relation:** `$buyer->orders()->findOrFail($id)` and
  `$seller->listings()->findOrFail($id)`. A different user's row returns 404, avoiding row-existence
  disclosure.
- **Never trust request ownership, prices, or statuses.** Read owner and price from authenticated
  relations/source records; status changes go through model behaviour.
- **Check twice:** hide invalid controls in the view and enforce the same rule server-side because
  another request may change state while the page is open.
- **Lock and reload mutable state:** stale cancel, decline, upload, verify, and reject requests must
  not overwrite newer state.
- **Uploads:** validate actual image content and size; let Laravel generate names; keep the old file
  until the new database path saves; delete the new file if saving fails.
- **Storage:** listing photos and DuitNow QR images use `public`; bank receipts use `local`
  (`storage/app/private`) and are streamed only after buyer/seller/admin authorization.
- **Inactive sellers:** only verified seller accounts appear/order normally. Urgent request opt-out is a
  different flag and must not affect normal trade.
- **Route identifiers:** constrain numeric IDs so malformed strings return 404 rather than reaching
  typed controller arguments.
- **Search/filter input:** handle array-shaped or unknown input safely rather than throwing 500.
- **JavaScript text:** do not interpolate user-controlled listing titles into confirmation scripts.
- **CSRF/session:** all state-changing forms use POST + CSRF; login regenerates session IDs.
- **Push click destinations:** the service worker always opens the fixed same-origin Available
  work URL and never follows a URL supplied in a push payload.
- **Admin separation:** every `/admin` route uses the Admin middleware; status methods independently
  reject non-Student targets and stale transitions.
- **Moderation tombstones:** admin removal changes guarded moderation state instead of deleting
  records needed by orders, ratings or audit history. Public/seller queries must enforce it too.

---

## 8. Design decisions and viva answers

| Decision | Defensible explanation |
|---|---|
| Class Table Inheritance | Shared identity belongs in `users`; subtype tables keep student/admin/buyer/seller attributes valid and make impossible combinations structurally harder. |
| Buyer/Seller overlap | One student routinely buys and sells, so the specialization is overlapping. Admin remains disjoint because it has no student row. |
| Shared primary-key names | `student_id`, `buyer_id`, `seller_id`, and `admin_id` are clear PK/FK labels while retaining the inherited parent ID value; Eloquent uses explicit keys. |
| QR creates Seller | A seller needs a payment destination before publishing; uploading the QR creates the seller subtype. “Become seller” is not a user goal/use case. |
| One listings table for products/services | Both use the same browse, order, payment, and review flow; `categories.type` records the real-world difference. |
| No inventory table | Sellers manually pause each listing, supporting one-off goods and repeatable services without false stock assumptions. |
| Listing options plus order snapshot | Options belong to one listing and hold seller-controlled prices; the order stores the selected label and agreed price so later edits cannot rewrite a completed agreement. |
| No cart | Direct QR payment is per seller and cannot be consolidated; a cart adds complexity without its main benefit. |
| No payment amount field | The expected amount is already `quantity × agreed_price`; buyer-entered amounts create typo/fraud disagreement. |
| Payment verification starts work | Seller verification is the moment the system knows the seller is willing to act on received funds; a second Start button would be forgotten. |
| Manual receipt confirmation | Seller marks Delivered; buyer confirms Received. The planned 60-minute fallback prevents indefinite stalling but requires a real scheduler before it is promised in UI. |
| Urgent request category via listings | A seller's offered categories already exist through listings, so another seller-category join table would duplicate data. |
| Web push is best-effort | Mobile battery optimisation can drop push; the Available work feed and its navigation count remain the guaranteed way a seller finds new requests, and push is only a bonus channel. |
| No in-app notification inbox | Every event already appears on the page where the user acts on it (Available work, request page, Incoming orders), so a separate inbox duplicated information and added a use case without a new user goal. |
| Seller soft delete | Stamping `deleted_at` lets a seller permanently withdraw any listing while every order keeps an intact record of what was bought; a hard delete was impossible once a listing had sold. |
| Fixed buyer price, first seller accepts | In a five-minute urgent request the buyer wants help fast, not a comparison task; one price that sellers accept as it is gives both sides one decision each, and removed a whole table (`broadcast_responses`) and a use case. |
| Row lock plus UNIQUE for first-wins | Locking the urgent request row makes simultaneous accepts queue so only the first succeeds; UNIQUE(`orders.urgent_request_id`) guarantees one order even if a future code path forgets the lock. |
| Final one-per-order reviews | A completed transaction earns one buyer review. No edit/delete flow prevents repeated rating manipulation, while ownership is derived through the order. |
| Custom Blade admin area | Three defined admin use cases do not justify adding Filament's separate Tailwind/build stack; ordinary Laravel middleware, controllers and Blade remain readable and use the same tested domain models. |
| Student-only UC17 status actions | Administrators inspect all accounts but only Student status is managed; protecting Admin accounts prevents accidental lockout and matches “Manage User Accounts” as the student-trust use case. |
| Separate listing availability/moderation | `availability_status` expresses the seller's choice; `moderation_status` expresses the admin's decision. Combining them would let a seller undo moderation by pressing Resume. |
| Review moderation tombstone | Hiding instead of deleting preserves the order audit trail and one-review UNIQUE key, while visible rating queries omit abusive content. |
| Stable category slug on rename | The name may improve without invalidating old category links; slug collisions are handled when the category is first created. |
| Read-only Admin transaction monitoring | UC19 supports oversight and dispute evidence without giving an administrator a hidden way to rewrite buyer/seller decisions or financial state. |
| Order value is not revenue | It totals expected non-cancelled order value for monitoring only; payment occurs directly between students and no money belongs to the platform. |

---

## 9. Use cases and implementation status

On 12 November 2026 the old UC14 Accept Response was removed and Respond Request renamed Accept
Request (see §6 Urgent Request design). Everything after it moved up one number, so the
inventory is now **29 use cases, UC01–UC29** (old UC15–UC30 = new UC14–UC29). Code comments,
routes, CSS and test headers, the SRS, the SDD and `SoSmart DIAGRAMS.drawio` (UCD, AD, SSD pages)
all use the new numbers. Dated §12 entries before 12 November keep the numbers of their time.

On 27 October 2026 the use-case inventory was replaced by the student's supervisor-reviewed
**30-use-case diagram** (`Smeb Clodd.drawio`; numbered copy “SMEBS UCD (numbered UC01-UC30).drawio”).
Supervisor rule: a “Manage …” use case must cover full CRUD; otherwise the operations are
separate use cases. Both Manage use cases below satisfy it. Log In is not a use case on the
diagram; being logged in is a precondition. Numbers follow the diagram's reading order (left
column top to bottom, then right column). The older 19-use-case numbering (UC01–UC19) in §12
evidence entries and some test class names is historical and does not match these numbers.
Since 10 November 2026 every code comment, route comment, CSS section header and test header uses
the numbering below; `routes/web.php` labels every route group with its use case(s), so it doubles
as the traceability index from diagram to code.

| UC | Use case | Actor(s) | Covers | Main implementation |
|---|---|---|---|---|
| UC01 | Register Account | Buyer, Seller | registration + email OTP | `Auth\RegisterController`, `Auth\VerifyOtpController`, `EmailOtp` |
| UC02 | View Profile | Buyer, Seller | profile page | `ProfileController@edit` |
| UC03 | Edit Profile «extend» UC02 | — | details, password, DuitNow QR (becomes Seller), urgent requests, phone-notification setting | `ProfileController` POST actions, `partials/push-settings` |
| UC04 | View Receipt | Buyer, Seller | | `PaymentController@receipt` |
| UC05 | View Product and Service | Buyer | list + details | `ListingController@index/show` |
| UC06 | Place Order | Buyer | | `OrderController@store` |
| UC07 | View Order | Buyer | list + details | `OrderController@index/show` |
| UC08 | Cancel Order | Buyer | | `OrderController@cancel` |
| UC09 | Make Payment | Buyer | view payment, pay by QR, upload receipt | `PaymentController@create/store` |
| UC10 | Mark as Received | Buyer | | `OrderController@confirmReceipt` |
| UC11 | Leave Review | Buyer | | `ReviewController`, `Order::leaveReview()` |
| UC12 | Create Urgent Request | Buyer | | `UrgentRequestController@create/store` |
| UC13 | View Urgent Request | Buyer | own request list + detail | `UrgentRequestController@index/show` |
| UC14 | Manage Product and Service | Seller | create, view, edit (incl. pause/resume), soft delete | `Seller\ListingController` |
| UC15 | View Incoming Order | Seller | list + details | `Seller\OrderController@index/show` |
| UC16 | Accept Incoming Order | Seller | accept or reject | `Seller\OrderController@accept/decline` |
| UC17 | Verify Payment | Seller | accept or reject receipt | `Seller\PaymentController` |
| UC18 | Mark as Delivered | Seller | | `Seller\OrderController@markDelivered` |
| UC19 | View Available Request | Seller | | `AvailableUrgentRequestController@index` |
| UC20 | Accept Request (was Respond Request) | Seller | accept the buyer's price; first seller wins; creates the order | `AvailableUrgentRequestController@accept`, `UrgentRequest::acceptBy()` |
| UC21 | View Dashboard | Admin | | `Admin\DashboardController` |
| UC22 | View Users | Admin | list + details | `Admin\UserController@index/show` |
| UC23 | Update Account Status | Admin | verify, suspend or reinstate a student account | `Admin\UserController@verify/suspend/reinstate` |
| UC24 | Moderate Product and Service | Admin | listing list + details, remove, restore | `Admin\ListingModerationController` |
| UC25 | Manage Category | Admin | create, view, edit, delete | `Admin\CategoryController` |
| UC26 | View Reviews | Admin | | `Admin\ReviewModerationController@index` |
| UC27 | Moderate Review | Admin | remove, restore | `Admin\ReviewModerationController@remove/restore` |
| UC28 | View Order and Payment | Admin | list + details, read-only | `Admin\TransactionController` |
| UC29 | View Urgent Request Details | Admin | list + details, read-only | `Admin\UrgentRequestMonitorController` |

Removed from the system on 27 October 2026: **View Notifications** (inbox) and **Update Offer**.
Admin's link to View Product and Service was folded into UC24 on 27 October 2026: the Admin
listing list and details are the opening steps of UC24, so each description has one actor.
On 28 October 2026 UC23 (was Suspend User), UC24 (was Remove Product or Service) and UC27 (was
Remove Review) were renamed so each name covers its opposite action (reinstate, restore) instead
of hiding it in an alternative course; none is called “Manage” because Admin cannot create or
delete users, listings or reviews. The Admin sidebar and headings follow: “Users” (was “Manage
users”) and “Products & services” (was “Listings”).

`include` means always; `extend` means optional/conditional.

### Next build order

1. Review Buyer 06 Confirm Order because its extra confirmation screen changes the current UC06 Place Order
   direct-submit flow; do not introduce it as a silent styling change.
2. Continue visual alignment through the remaining use cases; when a prototype sketch is absent,
   extend its established theme without inventing new system behaviour.
3. Scheduled jobs: delivered-order completion after 60 minutes and lapsed urgent request expiry.

Do not mistake an existing model method for a completed use case. A use case is complete only
when its controller, authorization, routes, views, invalid paths, and tests exist.

---

## 10. Important model API

| Call | Contract |
|---|---|
| `Student::asBuyer()` | `firstOrCreate` buyer; call only from writes because GET must not create rows |
| `Student::asSeller()` | creates seller subtype when a valid QR is uploaded |
| `Order::fromListing(...)` | locks the listing, validates any option through it, and snapshots seller, selected option and price; request cannot choose a price |
| `Order::fromUrgentRequest(UrgentRequest, Seller)` | creates urgent-request-derived order at accepted, quantity 1, price = buyer's `compensation`; call through `UrgentRequest::acceptBy()` |
| `Order::transitionTo(...)` | locks/reloads and is the only lifecycle gate |
| `Order::canBeCancelled()` | false after verified payment |
| `Order::decline()` | seller decline only from current pending state |
| `$order->needsSellerAction()` / query scope | one shared rule for badge, tabs, and filter |
| `$order->needsBuyerAction()` | buyer's move (pay, re-upload, confirm receipt); row marker and next-step panel only |
| `Order::total()` | exact `bcmul`, never float money arithmetic |
| `Order::autoCompletable()` scope | selects delivered orders older than 60 minutes; no job runs it yet |
| `Order::leaveReview()` | locks completed order and creates its one final buyer review |
| `Payment::verify($receiptVersion)` | accepted+pending only; atomic verify/start-work |
| `Payment::reject($receiptVersion)` | accepted+pending only; leaves order accepted |
| `Payment::receiptVersion()` | receipt-path fingerprint that rejects stale review forms |
| `Payment::replaceReceipt()` | allowed only after rejection |
| `Seller::averageRating()` | derived; lists should use `withAvg`/`withCount` to avoid N+1 |
| `Listing::removeByAdmin()` / `restoreByAdmin()` | changes guarded visibility without deleting history or seller availability |
| `Review::removeByAdmin()` / `restoreByAdmin()` | hides/restores feedback while retaining the one-review audit row |
| `UrgentRequest::raise(Buyer, categoryId, price, ?description)` | creates and refreshes so database defaults are available; price is required |
| `UrgentRequest::acceptBy(Seller)` | locks the request; refuses closed/expired/own/unpriced; closes it and creates one order atomically (first seller wins) |
| `UrgentRequest::live()` / `lapsed()` | checks both status and expiry truth |
| `UrgentRequest::targetSellers()` | verified, opted-in, matching-listing sellers except buyer |
| `Listing::delete()` (SoftDeletes) | seller soft delete; stamps `deleted_at`; `Listing::withTrashed()` reads deleted rows |

---

## 11. Completed fixes and lessons

These are resolved behaviours that must not regress:

| Earlier problem | Current protection |
|---|---|
| Project root exposed `.env` over HTTP | Laragon DocumentRoot points to `public/` |
| Five-minute urgent requests appeared eight hours long | App/database timezone pinned to Malaysia |
| OTP verification auto-logged-in and trapped user away from guest pages | Verification redirects to login with success message |
| Tailwind/Alpine style was difficult for the developer to explain | Rewritten to Blade + plain CSS + vanilla JS; no build step |
| Name/matric/email errors appeared too late | matching live validation plus authoritative server validation |
| Passwords could not be inspected | accessible show/hide toggles on register and login |
| Category model/relationship and explicit-key issues | corrected model relations and CTI explicit keys |
| Urgent request defaults absent on new models | use factory methods that refresh DB defaults |
| Urgent request expiration status update was blocked by fillable rules | direct guarded state assignment in model method |
| Seller-name search was missing | listing search includes `seller.user.name` while preserving category/availability |
| Urgent request opt-out incorrectly implied seller unavailable for ordinary sales | `is_available` now remains urgent-request-only |
| Payment and order could disagree after partial verification | one transaction; both change or both roll back |
| Stale cancel/decline/review could overwrite newer state | lock and re-read current order; verify required prior state |
| Old browser tab could review a replacement receipt | receipt fingerprint required by seller review action |
| Upload failure could delete old QR/photo/receipt | save new path first; preserve old file; clean failed new file |
| Suspended seller remained orderable | browse/detail/store all require verified seller account |
| Malformed filters or non-numeric IDs caused server errors | input shape checks and numeric route constraints |
| Listing title could break JavaScript confirmation | fixed confirmation text instead of interpolation |
| Concurrent listing deletion could hit an unhandled FK error | catch restriction and suggest pausing the listing |
| Seller lacked meeting-point information | show buyer's current saved delivery details after acceptance |
| Status labels made unsupported claims | neutral cancellation text; Accepted/Open labels; no promised scheduler |
| Selling action count differed between surfaces | one request-scoped shared query/composer |
| Buyer Home did not match the approved prototype | implemented Buyer 04 category rail and service feed |
| Empty marketplace said “listings in right now” | category wording is now conditional and tested |
| Verified admins logged into the student marketplace with no usable destination | role-based login now opens the protected administration workspace |
| Seller could undo an admin listing removal with Resume | independent moderation state blocks every seller mutation and all public/order/urgent request entry points |
| Deleting an abusive review would allow a replacement review | review is tombstoned, hidden and excluded from rating while UNIQUE(`order_id`) remains occupied |
| Category rename could break bookmarked links | update changes display fields but preserves the original generated slug |
| Administrator had no cross-system operational overview | UC19 dashboard and read-only order/payment/urgent request monitoring now expose accurate KPIs and evidence without adding mutation authority |
| A stale `active` urgent request looked live to an administrator | monitoring uses the semantic expiry time as well as the stored status |
| Numeric order/urgent request search could call an unavailable query helper | explicit primary-key comparison is used and regression-tested |
| Listing detail omitted the reputation evidence shown in the prototype | latest visible seller reviews are eagerly loaded with buyer identity; removed reviews stay hidden and no rating is stored redundantly |
| Desktop pages left excessive unused space beside the content | signed-in Buyer/Seller shells use 1200px, signed-in form shells use 900px, and Admin content fills the Grid column beside its flush-left sidebar |
| Admin user/listing tables showed too many rows at once | both directories now paginate at exactly 10 rows and retain active filters |
| One listing could not represent several seller-priced choices | normalized listing options drive a required buyer choice; the order snapshots its chosen label and database price |
| Old listing forms failed after adding pricing modes | a missing mode is treated as the original single-price form, preserving safe stale-tab submissions |
| UC19 order detail regression expected a missing boundary notice | the read-only administrator notice is restored and the full suite is green |
| A listing that had sold could never be deleted (RESTRICT) | seller Delete is a soft delete; orders and categories still reach the row via `withTrashed()` |
| A seller could raise their offer while the buyer's comparison page was open | Update Offer removed (27 October); since 12 November sellers send no offers at all |
| Comparing sealed offers in a five-minute window confused buyers and sellers | buyer names one price; first matching seller accepts it; `broadcast_responses` dropped |
| Farah's DuitNow QR and zaxck's five receipts were unrelated photos in the dev database | replaced by the standard `PlaceholderMedia` QR/receipt images (correct order amounts); old files left on disk; seeder now gives Farah `qr/farah-duitnow.png` |
| Denying phone-notification permission still pointed sellers to the removed notification inbox | `push-settings.js` now says new urgent requests still appear under Available work (28 October 2026; Node browser tests 5/5) |
| Refused actions printed in pale amber, matching Urgent request/Selling, and were easy to miss | `problem` flashes, rejected receipts and expired codes use the red `partials/alert` box with icon and title; amber is kept for “your turn” prompts (2 November 2026) |
| “Please try again” / “Reload the page” messages gave no usable next step after a redirect | receipt/QR save failures and stale payment/account messages now say what to choose or check |
| A failed submit low on a page (QR upload, receipt check) reloaded at the top with its error off screen | `form-errors.js` scrolls to and focuses the first error; long forms show a linked error summary |
| Focusing an errored field replaced its red border with the green focus outline; password fields never turned red | red focus outline on `.input-error`; `partials/password-field` adds `input-error` for server errors |
| Missing QR file showed Laravel's default “The qr code field is required.” | custom “Choose the image of your DuitNow QR first.” |
| Seller list showed “Waiting for seller” on orders the seller had to accept; amber badges and an amber Selling background hid which rows needed action | viewer-aware badge (“New order”), stage-only badge colours, amber row edge + “Your move:” line, neutral Selling tint |
| Empty “All” tab read “No all orders.” | “You have not ordered anything yet.” / “Nobody has ordered from you yet.” |
| On a 390px phone the main navigation ran off the right edge and order titles broke mid-word beside the badge and price | icons hidden below 460px with the row shared equally; badge/price drop below the title under 560px |
| Selling and Urgent request sub-tabs looked like the filter pills and sat above the heading on one area, below it on the other | shared underlined `.subnav`, printed by the layout under the header on both |
| The Available work count rendered grey because `.tab-count-alert` lived only in `selling.css` | moved to `components.css` |

### UC13 regression examples

| Tested scenario | Expected/current result |
|---|---|
| Accepted order, 2 × RM2.50, seller verifies | expected RM5.00; payment verified; timestamp set; order in progress |
| Seller rejects, buyer replaces, seller verifies | rejected → pending → verified; order accepted until verification |
| Buyer, other seller, or admin attempts seller review | buyer/other seller 404; admin 403; state unchanged |
| Seller submits form for an old replaced receipt | refused; latest receipt remains pending |
| Order save fails during verification | payment remains pending and order accepted |
| Stale cancellation after verification | refused; order remains in progress |
| New order + pending receipt + in-progress work | Selling action badge shows 3 |
| Final actionable order is delivered | badge disappears; buyer can complete receipt confirmation |
| QR/photo/receipt replacement save fails | original file and database path remain intact |
| Two sellers accept the same request | first seller gets the order; second is told “Another seller has already accepted this request.”; only one order exists |
| Seller accepts after the five minutes | refused with “This request has expired.”; no order |
| Rating is 0, 6, 4.5, array-shaped, or absent | validation rejects it; no review row is created |
| Two stale review forms are submitted | first review remains final; second is refused without replacement |
| Buyer submits HTML/script text in review | Blade escapes it when buyer and seller read the review |

---

## 12. Test evidence

12 November rename to **SoSmart** (Student Marketplace with Urgent Request System; feature
Emergency Broadcast → Urgent Request): `Broadcast` → `UrgentRequest` in the model, three
controllers (`UrgentRequestController`, `AvailableUrgentRequestController`,
`Admin\UrgentRequestMonitorController`), `SendUrgentRequestPush`, `UrgentRequestPush`, views
(`urgent-requests/`, `admin/urgent-requests/`, `partials/urgent-request-nav`), `urgent-requests.css`,
`urgent-request-countdown.js`, `urgent-request-price.js` (was `broadcast-offer.js`), routes
(`/urgent-requests…`, names `urgent-requests.*`, `admin.urgent-requests.*`) and tests
(`PostUrgentRequestTest`, `AcceptUrgentRequestTest`, `UrgentRequestPushTest`). Migration
`2026_11_12_000002_rename_broadcasts_to_urgent_requests` renames the table and
`orders.broadcast_id` → `urgent_request_id` (drops and recreates the CHECK `orders_source_xor`,
the UNIQUE and the foreign keys, which MySQL will not rename in place). Visible text: nav item
“Urgent”, “Send request · 5:00”, “Urgent requests”, page titles “… | SoSmart”, OTP email
“Your SoSmart verification code”. Environment: `APP_NAME=SoSmart`, `APP_URL=http://sosmart.test`,
databases `sosmart` (a copy of `smeb` with the migration applied: 36 orders, 27 requests, 7 linked
orders preserved) and `sosmart_testing`; logo `public/images/sosmart-logo.png`. Migration checked
up → down → up on `sosmart` with counts and constraint names compared each time, and the CHECK
still rejects a sourceless order. Full MySQL suite **327 tests, 1,652 assertions** (unchanged
totals); 69 routes; Node browser tests 5/5. The old `smeb`/`smeb_testing` databases were left in
place, untouched.

12 November simplified Urgent Request (buyer price → first seller accepts → order):
`broadcast_responses` dropped and UNIQUE(`orders.urgent_request_id`) added by
`2026_11_12_000001_replace_broadcast_offers_with_direct_accept`; `BroadcastResponse`,
`BroadcastResponseController`, `BroadcastAcceptanceController`, `broadcasts/respond` and the
buyer's offer-comparison dialog removed; `AvailableUrgentRequestController` and
`UrgentRequest::acceptBy()` added; price required on Create Urgent Request. `AcceptUrgentRequestTest` (15)
replaced `RespondToBroadcastTest` (13) and `AcceptBroadcastResponseTest` (11); other urgent request
tests updated for the required price and new wording. Scenarios: matching feed shows “Buyer pays
RMx”; accept creates an `accepted` order at the buyer's price with tampered fields ignored;
second seller refused with “Another seller has already accepted this request.”; expired refused;
own/non-matching/opted-out 404; database refuses a second order for one request; buyer sees
“{Seller} accepted · Order #n”; nav count drops after accept; old `/respond` routes 404. Full
MySQL suite **327 tests, 1,652 assertions**; 69 routes. `docs/usability-test.md` tasks 4 and 6
rewritten for the new flow. Same day: use cases renumbered UC01–UC29 (old UC15–UC30 shift down
one) in code comments, routes, CSS, test headers, this file, the SRS (headings, IDs, AD/SSD
appendices and eight new diagram images), the SDD (traceability matrix; class IDs renumbered to
201–221 controllers, 222–233 models, 234–236 PushSubscription/EmailOtp/UrgentRequestPush) and
`SoSmart DIAGRAMS.drawio` (UCD labels; AD and SSD grids re-packed with no gap). Suite rerun after
the comment changes: **327 tests, 1,652 assertions**.

11 November desktop pass: ten student screens rendered at 1280px (Home, order, pay, urgent request
list, create, available work, My listings, Incoming orders, new listing, profile). Two fixes:
Create Urgent Request's category tiles sit in one row of four from 641px (2×2 stays on phones), and a
grey line directly under a profile subheading now has a 14px gap before the next label. The
developer also removed the two field hints under the seller's offer form (`broadcasts/respond`).
Full MySQL suite **337 tests, 1,720 assertions**.

11 November UI/UX enhancement step 6 (Admin, light pass): `admin.css` greenish neutrals
(`#f4f5f1`, `#dfe2d9`, `#edf0e9` …) remapped to the lilac neutrals (`--cream-dark`, `--line`,
`--tint`, `--soft`); every urgent-request-only amber value (KPI card, compact rows, detail header,
description edge, offer price) remapped to the urgent tokens; the read-only evidence note is lilac
with a purple edge instead of peach. The blue “Admin” role pill is kept on purpose. All five Admin
status filter rows use the shared segmented `.filter-tabs` row; Reviews now lists “All” first
(default filter unchanged). `.category-tabs.filter-tabs` now carries the segmented-row rules, so a
later plain `.category-tabs { gap: 8px }` can no longer reopen gaps between segments. Full MySQL
suite **337 tests, 1,720 assertions**. Renders checked at 1440px (dashboard, orders & payments,
order detail, urgent request detail) and 1280px (My orders filter row).

11 November UI/UX enhancement step 5 (remaining student screens): listing detail on a phone now
reads picture → title → price and order panel → description → reviews (`display: contents` on the
content column with `order` and full-width children), with “Place order … RM5.00” on the button
(`#orderTotal` still updated by `order-total.js`) and the button sticky above the tab bar; desktop
keeps the two-column layout. Pay page: shorter copy, the amount as the lilac hero block above the
QR, “Upload receipt”. My listings rows: peach thumbnail, badge on the first line, Edit/Delete on a
second line on phones. Profile panels, listing cards, pay/listing/selling status colours and the
attention banner lose their shadows and last green/amber values. Login and register needed no
change. Full MySQL suite **337 tests, 1,720 assertions**. Renders checked at 390px (listing, pay,
My listings, profile, login, register) and 1280px (listing).

11 November UI/UX enhancement step 4 (order pages): both the buyer's and the seller's order page
now open with the shared `partials/order-head`: “Order #n”, one big status word written for the
reader (buyer “Pay Danish” / seller “Check the receipt” for the same order), a five-segment
progress bar (current segment peach when it is the reader's move), “Step n of 5 · stage”, and the
item row (picture, title, option/quantity/other party, total). The old five-row timeline, the
separate “Sold by / Ordered by” and “Summary” cards are gone; a “Details” card keeps the other
party, placed time and note, and the seller's “You receive”. Action buttons come first in the side
column. The status badge is kept visually hidden for screen readers and tests. The seller's
receipt-check panel is peach; review panels are white; no green or amber remains in `orders.css`,
`payments.css` or `selling.css` for these screens. Phone filter tabs now share the width (count
wraps under the word) instead of scrolling. One test updated (“Selected option” label removed;
the snapshotted option text is still asserted). Full MySQL suite **337 tests, 1,720 assertions**.
Renders checked at 390px and 1280px for a buyer order (accepted, delivered) and a seller order
(pending, receipt pending).

11 November status filters: the student lists' status filters (My orders, Incoming orders,
Urgent request list) are one segmented row (`.filter-tabs` in `components.css`): equal-width tabs
spanning the content width, “All” first, the current tab a white pill; the row scrolls sideways
on a phone. The seller's “Needs attention” tab is now “Your move”, matching the row markers. Admin
filter tabs keep their own `admin-filter-tabs` styling. Default filters are unchanged (Open /
Active). Full MySQL suite **337 tests, 1,720 assertions**; renders checked at 1280px (My orders,
Urgent request list) and 390px (Incoming orders).

11 November UI/UX enhancement step 3 (Create Urgent Request and the live request page): the
create form is a pink-red heading, 2×2 category tiles, a short note, RM3/RM5/RM10/Other
quick-pick chips that fill the existing optional `compensation` field (`public/js/urgent-request-offer.js`;
without JavaScript the number box is simply shown), and a “Send request · 5:00” button pinned above
the phone tab bar. The request page opens with a `.live-block`: pink-red while active with a big
`M:SS` countdown and a shrinking bar (`urgent-request-countdown.js` drives both; digits pulse in the
final minute, not under reduced motion), lilac “Time's up” / “Done” once over. Offers are compact
rows, cheapest first with the first outlined in purple; accepting is purple because the urgency
ends at the choice. Two tests updated for new wording (“Sellers may offer a different price.”,
“left for offers”). Full MySQL suite **337 tests, 1,720 assertions**; Node 5/5. Renders checked at
390px (create, live request) and 1280px (create, expired request with offers); the live render
rewound a closed urgent request inside a rolled-back transaction, so no data changed.

11 November UI/UX enhancement step 2 (Home feed and order-list rows): phone Home now reads
greeting → lilac search pill (magnifier submits, × clears) → one scrolling chip row → “Available
now” → a two-column card grid (description and seller hidden at that width; `display: contents`
on the feed with `order` on its children, and the rail's desktop `flex-basis` reset). Desktop keeps
the category rail with the pill search above the heading. Order-list rows show only the date (and
the buyer's name on the seller's list); tests that identified rows by “Order #N” now use the row
link. Full MySQL suite **337 tests, 1,719 assertions**. Headless-Edge renders checked at 390px
(Home, search result, My orders) and 1280px (Home).

11 November UI/UX enhancement step 1 (foundation): new `:root` tokens, fonts, pill buttons,
flat white areas, recoloured logo, pink-red urgent request hero/sub-nav and the phone bottom tab bar
(`header.css`). Full MySQL suite **337 tests, 1,718 assertions**; 5 Node browser tests pass.
Headless-Edge renders checked at 1280px (Home, order page) and 390px (Home, My orders, Urgent request
list, Create Urgent Request, Incoming orders). Per-screen stylesheets still carry some hard-coded
green/amber values; those are replaced screen by screen in the following steps.

10 November use-case numbering and stale-comment clean-up: every `UCnn` reference in `app/`,
`routes/`, views, CSS and tests was remapped to the 30-use-case diagram (§9); Log In and the OTP
step are described as a precondition and part of UC01 rather than numbered. Stale claims were
corrected: “one editable response” (Update Offer was removed), “will be a separate controller”,
the “scheduled job does this automatically” comments (now stated as planned, not built), the
“inbox records retained” push log message, and the push setup message telling users to reopen the
removed Notifications page (now “your Profile”). Two admin-visible strings no longer show
internal numbers (“This page is read-only.”, “Administrator accounts cannot be verified,
suspended or reinstated here.”). Full MySQL suite **337 tests, 1,718 assertions** in 88.2 seconds;
`MonitorTransactionsTest` now also asserts “UC19” is absent; `php -l` clean on `routes/web.php`
and all of `app/`; 5 Node browser tests pass. No route, flow or schema change.

2 November UI clean-up Phase 4 (page tops and phone width): full MySQL suite passed **337 tests,
1,717 assertions** in **52.7 seconds**. New `PageTopLayoutTest` (**5 tests, 48 assertions**)
covers: no area label on six signed-in pages; on Incoming orders the sub-nav comes before the
flash message, which comes before the heading and the filters; the current Selling tab (and only
it) carries `aria-current`, and the listings heading reads “My listings”; both Urgent request list
pages print the amber sub-nav before the hero while the request detail page prints none; Home,
My orders and Profile print no sub-nav. Visual check (the Chrome extension was not connected):
pages were rendered through the Laravel kernel as seeded users with an in-memory session (GET
only, nothing saved) and captured with headless Edge — desktop 1280px for Incoming orders, My
listings, Available work and My orders; phone 390px (inside a 390px iframe, because Edge will not
lay a window out below about 500px) for My orders, Incoming orders and Urgent request; and 360px for
My orders. Before the fix, the 390px captures showed the cut-off navigation and titles broken
mid-word; after it, neither appears. Real-device checking remains with the user.

2 November UI clean-up Phase 3 (whose move it is): full MySQL suite passed **332 tests, 1,669
assertions** in **33.8 seconds**. New `OrderTurnDisplayTest` (**9 tests**) covers: the eight
status/receipt combinations of `needsBuyerAction()`; a seller's pending order reads “New order”
with “Your move: accept or decline this order.”; seller rows waiting on the buyer (to pay, to
confirm) have no marker; three seller rows give three different lines with exactly two marked; the
seller order page badge; the buyer list marks pay and confirm rows (exactly two); buyer rows
waiting on the seller stay neutral and a pending row prints no duplicate line; the buyer order
page panel turns amber only on the buyer's move; empty “All” tabs. `VerifyPaymentTest` now expects
“check the payment receipt.” Browser check on development data (read only): Farah's Incoming
orders on sosmart.test showed amber-edged “New order” rows and neutral “Waiting for zaxck to pay.”
rows on the toned-down background; Arif's My orders marked orders #7, #6 (confirm), #4 (new
receipt) and #2 (pay RM4.00), left #1 pending with only its badge, and order #2's page showed the
amber “Your move.” panel. Phone width was not checked.

2 November UI clean-up Phase 2 (form errors): full MySQL suite passed **323 tests, 1,620
assertions** in **29.9 seconds**; the 5 Node browser tests still pass and `form-errors.js` /
`alerts.js` pass `node --check`. New `FormErrorDisplayTest` (**9 tests**) covers: an urgent request with
no category and compensation −5 shows “2 things need fixing” linking `#category_id` and
`#compensation`, marks the card group, and prints the error before the hint; a listing with an
empty title and an empty option name links `#title` and `#options_0_name` (old `option_name_0` id
gone); empty registration reads “4 things need fixing” in field order; one profile error reads in
the singular; a wrong current password reopens the dialog, turns the box red and adds no details
summary; a clean page has no summary or `has-error`; a review without a rating marks the stars;
the stale-receipt hint no longer says “Reload”; a missing QR file gets the plain message. Browser
check as Arif (validation failures only, nothing saved): the urgent request summary was focused on load,
its compensation link focused the field with a red outline, choosing a card cleared the red cards,
and an empty QR upload scrolled the page to the QR box (scrollY 756) and focused it. Not checked:
phone width, the listing form's Add choice button in a browser (its ids changed; the template
substitution is unchanged), and the register page in a browser.

2 November UI clean-up Phase 1 (shared message boxes): full MySQL suite passed **314 tests,
1,581 assertions** in **41.6 seconds**. New `FlashMessageTest` (**9 tests, 36 assertions**)
covers: a refused pay attempt renders the red box with `role="alert"` and no amber; a success
flash renders green with `role="status"`; the close button is printed `hidden` and `alerts.js` is
loaded; flash text is escaped; no message box without a flash; the admin layout and login page use
the shared box (no inline margin style); a rejected receipt is red and not closable; a missing QR
stays an amber prompt. Browser check (development data, nothing changed): Arif's pending-order
pay redirect showed the red “Couldn’t do that” box; the close button removed it; a green box
injected in the browser for comparison and the profile's amber “No DuitNow QR yet” notice were
inspected at desktop width. Phone-width appearance was not checked.

28 October use-case renaming (UC24 Update Account Status, UC25 Moderate Product and Service,
UC28 Moderate Review; Admin sidebar “Users” and “Products & services”): full MySQL suite passed
**305 tests, 1,545 assertions** in **47.5 seconds**. Focused run of `ManageUserAccountsTest` and
`ModerateMarketplaceContentTest`: **28 tests, 231 assertions**. New test: the Admin user directory
heading is “Users” and “Manage users” no longer appears; the listing moderation test now expects
the “Products and services” heading and sidebar label. Labels only; no route, flow or schema
changed. No browser visual check was done.

28 October ERD documentation update: read-only check of development MySQL `sosmart` confirmed
`listings.deleted_at` (timestamp, nullable, default NULL), no `notifications` table, and 21
applied migrations. `docs/relationship-erd.html` now shows 14 table cards and 18 relationships
(notifications card, its dashed link and the dashed-line legend removed; `deleted_at?` added to
listings; “one editable offer” corrected to “one final offer”); its embedded script passed
`node --check`. `docs/data-model.html` adds `deleted_at` to the Listing domain class, design
class, ERD box and dictionary (75 columns, 21 migrations). Headless Edge screenshots of both
pages showed the changed cards rendering without overlapping lines.

27 October supervisor-driven scope update (Manage Product and Service CRUD with pause/resume on
the edit page and seller soft delete; Update Offer removed; Notifications inbox removed and
push setting moved to Profile; dev images replaced): full MySQL suite passed **304 tests,
1,541 assertions** in **30.6 seconds**. Focused runs: listings/moderation/orders/tracking/admin
monitoring **87 tests, 484 assertions**; urgent request posting/response/acceptance/push **44 tests,
231 assertions**; profile/push/account-status/login/urgent request **87 tests, 412 assertions**. The 13
`ViewNotificationsTest` tests were deleted with the feature; new tests cover the edit-page
pause/resume, themed delete dialog, soft delete with orders, marketplace/edit/order 404s after
deletion, urgent request non-matching, protected category, refused second offer, read-only sent offer,
profile push setting for sellers only, and `/notifications` 404. The 5 Node browser-behaviour
tests pass with the worker now opening `/urgent-requests/available`. Development database `sosmart`:
migrations `2026_10_27_000001` (listings `deleted_at`) and `2026_10_27_000002` (drop
`notifications`, 50 rows) applied; `route:list --except-vendor` shows 71 routes. No browser
visual check of the changed pages was done in this session.

12 October complete verb-labelled ERD: `docs/relationship-erd.html` now uses one connected
canvas with 15 unique table cards (14 domain tables plus push subscriptions), their current
columns, and 19 verb-labelled relationships with literal endpoint cardinalities. A static
Node check confirmed 15 distinct IDs, 19 valid source/target references, and a verb and two
cardinalities on every line; the embedded JavaScript passed `node --check`. Browser visual
inspection remains unverified. No database or application flow changed, so the MySQL regression
suite was not rerun.

6 October data-model documentation reconciliation: read-only inspection of development MySQL
`sosmart` using `SHOW CREATE TABLE`, `SHOW FULL COLUMNS`, `SHOW INDEX` and the migration ledger
confirmed 19 applied migrations. `docs/data-model.html` covers 13 included tables, 74 columns
and 17 foreign keys, excluding `notifications`, `push_subscriptions` and Laravel infrastructure.
Added listing options, order choice snapshots, listing/review moderation and composite uniqueness;
corrected subtype and optional payment/review cardinalities. Documentation checks compare every
included dictionary column/type/nullability/key/default and ERD column with the captured schema,
and parse both SVGs. Browser visual verification was unavailable because the browser tool blocks
local file URLs. No database records or application flows changed; the MySQL test suite is not
required for this documentation-only update.

Push-delivery diagnostics: full MySQL suite passed **307 tests, 1,541 assertions** in
**34.036 seconds**. Job logs distinguish skipped recipient/request conditions from completed
attempts; sender logs record HTTP status, acceptance and expired-endpoint results without
subscription URLs or keys. Added assertions cover accepted-service and skipped-job logging.
Restart the long-running queue worker to load these diagnostics. User confirmed notifications
appear when reopening Chrome; immediate background delivery on the Xiaomi remains unresolved.

Queued new-urgent-request push: full MySQL suite passed **307 tests, 1,539 assertions** in
**45.566 seconds**. Focused urgent request posting/delivery tests passed **20 tests, 87 assertions**;
real encryption with a simulated HTTP push service passed **1 test, 17 assertions**. Coverage
includes matching recipients/devices, queue failure preserving inbox records, missing configuration,
TTL, expiry/closure, suspension/opt-out/moderation changes, deleted/reassigned subscriptions,
expired endpoints, retryable failures, encrypted payload and rejection of non-FCM destinations.
The five Node browser-behavior tests remain passing. These automated tests make no live push
requests. User confirmed the prior local display test; actual queued phone delivery remains pending.

1 October Web Push subscription UI: full MySQL suite passed **297 tests, 1,500 assertions**
in **62.808 seconds**. `PushSubscriptionTest`: **10 tests, 74 assertions**, covering auth,
inactive accounts, endpoint/key validation, idempotency, ownership, private-key exclusion,
disable, logout and suspension cleanup. Five Node behavior tests passed via
`node --test tests/Browser/push-settings.test.cjs`, covering permission denial, HTTPS,
save failure, enable/disable/local-test behavior and safe worker destinations. Both scripts
passed `node --check`. Ngrok served the worker, setup JS and CSS with HTTP 200 and correct
content types. Actual phone permission/display and visual confirmation remain with the user.

1 October Web Push preparation: VAPID configuration loads and key lengths validate without
printing secrets. Focused subscription-storage tests passed **3 tests, 11 assertions**;
full MySQL suite passed **287 tests, 1,426 assertions** in **29.993 seconds**. Coverage includes
multiple devices, endpoint uniqueness across users, hidden subscription secrets, and owner
deletion cleanup. Composer audit after the guided dependency updates reported no advisories.
This verifies storage preparation, not actual phone push delivery.

30 September phone-access fix: the full MySQL suite passed **284 tests, 1,415 assertions**
in **43.500 seconds**. `ProxyUrlTest` adds three checks: loopback HTTPS forwarding,
direct local HTTP, and rejection of a scheme override from an untrusted client.
Live ngrok `/login` HTML now uses HTTPS for assets and form actions. All three login
stylesheets, its JavaScript and logo returned HTTP 200 with their correct content types.
Phone layout appearance still requires a device check.

Latest full MySQL suite, after admin pagination, listing options, stale-form compatibility and the
development-data reset:

```text
281 tests passed
1,406 assertions
73.861 seconds
```

Focused option + pagination run: **65 tests, 377 assertions** before one legacy empty-form
expectation was adjusted; the corrected Manage Listing run passed **23 tests, 80 assertions**.
Focused stale-form regression + Manage Listing run: **30 tests, 109 assertions**.

Focused UC10 run: **12 tests, 84 assertions**.  
Focused UC10 + order tracking + rating display: **45 tests, 183 assertions**.
Focused UC05 run after visual alignment: **13 tests, 56 assertions**.
Focused Buyer 05 UC06 + UC07 run: **27 tests, 100 assertions**.
Focused UC07 run: **12 tests, 52 assertions**.
Focused UC17 run: **12 tests, 89 assertions**.  
Focused UC17 + login + active-session rules: **26 tests, 139 assertions**.
Focused UC18 run: **13 tests, 123 assertions**.
Focused UC19 run: **11 tests, 114 assertions**.  
Focused UC19 + login redirect regression: **20 tests, 148 assertions**.

| Test file | Coverage | Count |
|---|---|---:|
| `Auth/RegistrationTest` | UC01 and server-side validation | 13 |
| `Auth/VerifyOtpTest` | UC02 | 9 |
| `Auth/LoginTest` | UC03 including role-based destination | 9 |
| `AccountStatusTest` | active middleware and suspension | 5 |
| `ManageProfileTest` | View/Edit Profile, upload safety, seller-only push setting, `/notifications` 404 | 19 |
| `BrowseListingsTest` | UC06 feed, empty state, search, category and N+1 ceiling | 15 |
| `PlaceOrderTest` | UC07 including listing choices, option ownership/snapshots, detail reputation, review visibility/escaping and price tampering | 15 |
| `TrackOrderTest` | UC09, ownership/IDOR, thumbnails and buyer open count | 18 |
| `MakePaymentTest` | UC08 and private receipt storage | 17 |
| `ManageListingTest` | Manage Product and Service: single/multi-price validation, option replacement, ownership, edit-page pause/resume, themed delete and soft delete | 29 |
| `ManageIncomingOrderTest` | UC12 | 15 |
| `VerifyPaymentTest` | UC13, stale actions, rollback, badges and themed confirmation | 20 |
| `PostUrgentRequestTest` | Create Urgent Request: expiry ownership, targeting via Available work, no notification table, privacy | 11 |
| `AcceptUrgentRequestTest` (replaced `RespondToBroadcastTest` and `AcceptBroadcastResponseTest` on 12 November) | UC19/UC20: matching feed with buyer price, direct-URL guards, exact order at buyer's price, first seller wins, expired refusal, UNIQUE backstop, buyer sees who accepted, nav count | 15 |
| `LeaveReviewTest` | UC10 validation, ownership, finality, safe display and derived seller rating | 12 |
| `ManageUserAccountsTest` | UC17 admin gate, 10-row pagination, search/filter, profile, transitions, stale forms and account protection | 13 |
| `ModerateMarketplaceContentTest` | UC18 admin gate, 10-row listing pagination, listing/review tombstones, rating, urgent request targeting, category CRUD and stale actions | 14 |
| `MonitorTransactionsTest` | UC19 dashboard KPIs, exact totals, order/payment filters, effective urgent request expiry, private evidence and read-only boundaries | 11 |
| `SystemRegressionTest` | malformed input, suspended sellers, replacement-file safety | 7 |
| Feature + Unit example smoke tests | base application | 2 |

Browser checks have covered auth, Buyer Home, category/search results, profile, buyer orders,
order thumbnails, seller listing/order pages, the Needs attention filter, and the themed payment
confirmation dialog. UC14 browser checks covered navigation, empty state, the category form and
fixed five-minute explanation. UC15 browser checks covered the seller sub-navigation and matching
empty state. UC16 browser checks covered the buyer request-detail and expired/no-offer state
without changing development records. Passing tests are evidence for
covered cases, not proof that no possible bug exists. Stale-state tests simulate
outdated forms/models; they are not a multi-user load test. Latest browser checks did not mutate
real development payments and did not send a live OTP.
UC17 browser checks covered the account directory, unverified student profile and themed verify
dialog without changing development account status.
UC18 browser checks covered listing moderation, category management, review filtering and the
themed review-removal dialog without changing development moderation state.
UC19 browser checks covered the dashboard, paginated order/payment table, urgent request monitor,
urgent request offer history and converted-order detail without changing development transaction state.
UC05 visual-alignment browser checks covered its desktop header, dependable-inbox panel, filter
tabs and zero-notification empty state. Populated rows for every implemented notification type are
covered by the focused feature suite.
Buyer 05 browser checks covered a populated seller-review page, live quantity change from 1 to 2
with RM0.10 changing exactly to RM0.20, and the paused-listing notice with no order form.
Shared-width browser checks covered Buyer Home, My Orders, Urgent request, Selling and Notifications at
1200px. The Admin dashboard and orders table were checked at a 1920px viewport: its 245px sidebar
remained flush left while the 1660px content column and 1564px table used the remaining workspace.

---

## 13. Development seed data

Seeded accounts use password `password`.

| Account | Role/test purpose |
|---|---|
| `rahman@uitm.edu.my` | admin; student areas should return 403 |
| `aina@student.uitm.edu.my` | buyer + seller, three listings, QR; main seller journey |
| `danish@student.uitm.edu.my` | buyer + seller, three listings, QR; second-owner checks |
| `meiling@student.uitm.edu.my` | buyer + seller, two listings, QR |
| `arif@student.uitm.edu.my` | buyer only, no QR; not-yet-seller paths |
| `farah@student.uitm.edu.my` | buyer + seller, urgent request opt-out, placeholder QR `qr/farah-duitnow.png` |
| `nurul@student.uitm.edu.my` | unverified account gate |

Base seeder result after the 29 September reset: seven users, four categories, nine listings with
one unavailable, two options on `Campus Ride`, fourteen orders across all six statuses, all three
payment statuses, and three urgent requests. `Campus Ride` demonstrates “UiTM to Merlimau” at RM10 and
“UiTM to Melaka Sentral” at RM40. `PlaceholderMedia` draws harmless QR/receipt placeholders;
seeded QR images are not payable codes.

---

## 14. Known gaps

1. **Scheduled jobs are not built:**
   - delivered order older than 60 minutes → completed;
   - active urgent request past five minutes → expired status.
   Scopes exist, but no job/scheduler invokes them.
2. Desktop remains the primary FYP target. The main student screens were checked at 390px and
   360px on 2 November 2026 (navigation, order lists, Selling, Urgent request, Profile, an order page);
   the Admin workspace and the remaining forms have not been checked at phone width.
3. `docs/stack-explained.md` is old brainstorming and may mention Tailwind. Do not use it
   as implementation truth. `docs/data-model.html` was reconciled with the live schema on
   6 October 2026; it deliberately excludes notification and push-subscription tables.

---

## 15. Reference documents and authority

| File | Role |
|---|---|
| `SystemContext.md` | single working agreement, current design, progress and known gaps |
| `database/migrations/` | authoritative schema/types/constraints |
| `routes/web.php` | authoritative application routes |
| `docs/web-prototype.html` | 26-screen desktop visual reference; not automatic feature approval |
| `docs/use-case-diagram.html` | use-case diagram and traceability; currently the most reliable old design document |
| `docs/data-model.html` | live-schema-verified domain/design/ER diagrams and dictionary (6 October 2026, updated 28 October 2026 for `listings.deleted_at` and the dropped `notifications` table); excludes push subscriptions and Laravel infrastructure |
| `docs/relationship-erd.html` | one complete verb-labelled ERD with each of the 13 domain tables and push subscriptions shown once (updated 28 October 2026), current columns and literal endpoint cardinalities; distinguishes database cardinality from application-only rules |
| `docs/lofi-prototype.html` | earlier mobile wireframes; deferred |
| `docs/schema-reference.html` | historical schema reference; verify against migrations |
| `docs/stack-explained.md` | historical explanation; Tailwind/build guidance is stale |

When documents disagree, use this order:

1. migrations and current executable code;
2. `SystemContext.md` for agreed intent, workflow and progress;
3. current web prototype for visual direction;
4. older CSP600 diagrams/notes only as historical brainstorming.

---

## 16. Do not regress these rules

- Do not add unapproved scope.
- Do not add a cart, escrow, in-app chat, automatic stock decrement, or fake payment gateway.
- Do not store seller rating, accepted urgent request seller, order total, or payment amount redundantly.
- Do not add generic timestamps to domain tables.
- Do not let `sellers.is_available` hide normal listings.
- Do not accept owner, seller, agreed price, payment status, or order status from request input.
- Do not make public URLs for payment receipts.
- Do not expose controls for unfinished features as if they work.
- Do not reintroduce Tailwind, Alpine, Vite, a frontend framework, or a build step.
- Do not use SQLite for the test suite.
- Do not skip focused and full regression testing after a flow change.
- Do not claim a scheduled behaviour exists merely because its query scope or constant exists.
- Do not treat old `docs/` material as more authoritative than current migrations/code.
