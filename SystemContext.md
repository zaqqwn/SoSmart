# SMEB — Complete System Context

Last consolidated: **29 September 2026**
Current phase: **CSP650 development**  
Current verified result: **281 tests, 1,406 assertions, all passing; 74 application routes**

This is the single authoritative project context for the Student Marketplace with Emergency
Broadcast System (SMEB). Read this file before changing the system. When implementation changes,
update the affected section here in the same unit of work.

The current code and migrations are authoritative for executable details. Files in `docs/`
that predate implementation are design references, try to make the system look as similar as the web-prototype.

---

## 1. Project purpose and scope

SMEB is a UiTM Final Year Project: CSP600 proposal completed, CSP650 development in progress.
It is a peer-to-peer campus marketplace where students:

- register using a UiTM student email and verify it by OTP;
- publish services or goods;
- order directly from another student;
- pay the seller using the seller's DuitNow QR and upload a private receipt;
- track delivery and review a completed order; and
- use the flagship Emergency Broadcast flow for urgent category-based requests.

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
registration, authorization, ordering, payment, statuses, broadcasts, or another system flow
does require focused tests and the full suite.

---

## 3. Technology and environment

| Area | Current choice |
|---|---|
| Framework | Laravel 13.26.1 |
| Language | PHP 8.3.30 |
| Database | MySQL 8.4.3 through Laragon |
| Server | Laragon on Windows |
| Views | Blade (`.blade.php`) |
| Front end | Plain CSS and vanilla JavaScript |
| Tests | PHPUnit 12, using MySQL database `smeb_testing` |
| Timezone | `Asia/Kuala_Lumpur`; database `+08:00` |
| Admin | Custom Blade controllers and views; no separate admin framework |
| Push | `minishlink/web-push` planned, not installed |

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
generated column. `phpunit.xml` points to `smeb_testing` and uses the array mail driver.

Do not run `php artisan migrate:fresh --seed` on an existing database unless a full reset is
explicitly requested: it deletes all records. `php artisan storage:link` must exist for public
listing images and QR codes. Payment receipts are private and never use that public link.

### Environment safety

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
| `admin.css`, `auth.css`, `home.css`, `listings.css`, `notifications.css`, `orders.css`, `payments.css`, `profile.css`, `selling.css` | styles unique to one screen family |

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

- Forest green `#0d631b`
- Amber gold `#fcab28`
- Cream `#fcf9f2`
- Inter typeface
- Emergency Broadcast uses stronger amber so it is visually distinct from ordinary trade.
- Use icons, active navigation, section labels, restrained shadows, and contextual background
  tints. The result should be neither maximalist nor bare.
- Colour must not be the only status signal; keep text labels and accessible attributes.
- Signed-in Buyer/Seller pages use the prototype's 1200px shell rather than leaving a narrow
  1000px strip in the middle of a desktop screen. Admin keeps its sidebar flush left and lets the
  content column consume all remaining width; CSS Grid already supplies the sidebar offset.

### Current prototype alignment

- Auth screens 01 Login, 02 Register, and 03 OTP Verification are accepted as they are.
- Buyer 04 Home — Service Feed is implemented from `docs/web-prototype.html`: Home navigation,
  desktop category rail, responsive horizontal category row, “Available now” feed, seller-aware
  search, category-labelled listing media, seller initials, ratings, and price cards.
- UC05 Notifications follows the prototype's grouped activity-inbox design with a dependable
  in-app-record explanation, unread/all counters, type-specific icons, compact activity rows and
  matching empty states. It does not claim web push exists; database notifications are the current
  reliable delivery layer.
- The shared guest, signed-in and Admin headers use the combined marketplace/broadcast image mark.
  The signed-in mark returns to `/browse`, and the former adjacent “Student Marketplace” label is
  intentionally omitted so the new symbol stands alone.
- The Emergency Broadcast panel links to the working UC14 five-minute request form. Broadcast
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

There are **14 domain tables**. Laravel also maintains infrastructure tables such as `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, and `sessions`.
Migrations are authoritative for types and constraints.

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
| `listings` | `id` PK; `seller_id` FK → sellers CASCADE; `category_id` FK → categories RESTRICT; `title` VARCHAR(150); `description`; `price` DECIMAL(8,2); `price_unit` VARCHAR(30) NULL; `image_path` NULL; `availability_status` enum(available,unavailable) default available; `moderation_status` enum(visible,removed) default visible |
| `listing_options` | `id` PK; `listing_id` FK → listings CASCADE; `name` VARCHAR(100); `price` DECIMAL(8,2); UNIQUE(`listing_id`, `name`) |
| `broadcasts` | `id` PK; `buyer_id` FK → buyers CASCADE; `category_id` FK → categories RESTRICT; `description` NULL; `compensation` DECIMAL(8,2) NULL; `status` enum(active,closed,expired) default active; `expires_at` default NOW()+5 minutes |
| `broadcast_responses` | `id` PK; `broadcast_id` FK CASCADE; `seller_id` FK → sellers CASCADE; `message` NULL; `proposed_price` DECIMAL(8,2); `status` enum(pending,accepted,declined) default pending; generated `accepted_marker` |
| `orders` | `id` PK; `buyer_id` FK → buyers RESTRICT; `seller_id` FK → sellers RESTRICT; `listing_id` FK NULL RESTRICT; `broadcast_id` FK NULL RESTRICT; `quantity` default 1; `agreed_price` DECIMAL(8,2); `selected_option` VARCHAR(100) NULL; `notes` NULL; `status` enum(pending,accepted,in_progress,delivered,completed,cancelled) default pending; `order_date` default NOW(); `delivered_at` NULL |
| `payments` | `id` PK; `order_id` FK UNIQUE CASCADE; `receipt_path`; `status` enum(pending,verified,rejected) default pending; `verified_at` NULL; **no amount** |
| `reviews` | `id` PK; `order_id` FK UNIQUE CASCADE; `rating` TINYINT; `review_text` NULL; `review_date` default NOW(); `moderation_status` enum(visible,removed) default visible |
| `notifications` | Laravel database notification UUID PK; `type`; polymorphic recipient; `data`; `read_at` NULL; framework timestamps |

The application does not offer “Keep me logged in,” although Laravel's nullable
`remember_token` column remains in the users migration as framework infrastructure.

### Database rules that must not be removed

1. An order has exactly one source:
   `CHECK ((listing_id IS NULL) <> (broadcast_id IS NULL))`.
2. `reviews.rating` is constrained to 1–5.
3. `reviews.order_id` is UNIQUE: one review per order.
4. `payments.order_id` is UNIQUE: Order → Payment is one-to-one.
5. `broadcast_responses` has UNIQUE(`broadcast_id`, `seller_id`): one editable offer per seller.
6. Generated `accepted_marker` plus UNIQUE(`broadcast_id`, `accepted_marker`) allows at most one
   accepted response per broadcast while permitting many pending/declined rows.
7. `listing_options` has UNIQUE(`listing_id`, `name`): one listing cannot repeat a buyer-choice
   label. MySQL's normal case-insensitive collation and matching validation reject case-only copies.

Delete behaviour expresses UML ownership:

- **CASCADE = composition:** dependent subtype rows, listing options, payments, reviews, and responses disappear
  with their parent.
- **RESTRICT = aggregation/history protection:** a referenced category, listing, buyer, seller,
  or broadcast cannot be deleted while an order needs it.

### Deliberately derived, never stored

| Value | Source | Reason |
|---|---|---|
| Seller rating | average reviews through the seller's orders | a stored rating would drift from its reviews |
| Accepted broadcast seller | response where `status='accepted'` | no duplicate `broadcasts.accepted_by` state |
| Order total | `quantity × agreed_price` via `bcmul` | exact and already derivable |
| Payment amount | order total | buyer never types an amount into SMEB |

### Timestamps

Domain models have `public $timestamps = false`; do not add generic Eloquent
`created_at`/`updated_at` columns. Only Laravel's `notifications` table keeps them. Meaningful
times have explicit names: `email_verified_at`, `order_date`, `delivered_at`, `verified_at`,
`review_date`, and `expires_at`.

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
  orders and emergency-broadcast category matching all exclude it.
- Seller availability and admin moderation are separate facts. Restoring a listing never changes
  `availability_status`; a listing paused by its seller stays paused. A seller cannot edit,
  republish or delete a listing while an administrator has removed it.
- Removing a review is also a reversible tombstone. Student order pages hide its stars and text,
  seller rating/count calculations exclude it, and the original row remains linked to the order.
  This preserves UNIQUE(`order_id`), so moderation cannot be exploited to submit a replacement.
- Admins can create and edit categories. The slug is generated on creation and deliberately stays
  stable after a rename so old URLs do not break. Only the approved local icon keys are accepted.
- A category can be deleted only when it has no listings and no broadcasts. The controller checks
  both relationships and the database RESTRICT foreign keys remain the final race-condition guard.
- Listing/review status transitions lock and reload the row. Repeating a stale Remove or Restore
  action is refused without overwriting the current state.

### Transaction monitoring (UC19)

- The Admin dashboard at `/admin` shows Student, available-listing, order, non-cancelled order-value,
  verified-payment and live-broadcast KPIs plus recent order and broadcast activity.
- “Order value” is an oversight metric calculated exactly from `quantity × agreed_price`; it is
  explicitly not platform revenue because SMEB never processes or holds the students' money.
- Orders and payments can be searched by order ID or participant identity and filtered by order
  status, payment status and listing/broadcast source. Admin can inspect the source, participants,
  timeline, review and privately stored receipt, but cannot change transaction state.
- Broadcast monitoring distinguishes a stored `active` value from an effectively expired request,
  so a request past `expires_at` is reported correctly before the scheduled cleanup job exists.
- Admin may inspect all offers for audit purposes, including accepted/declined state and the linked
  order. This does not reveal sealed competing offers to sellers and provides no Admin close/select
  action; buyer and seller lifecycle authority remains unchanged.
- Every UC19 route remains behind authenticated, active-account and Admin middleware. Numeric IDs,
  malformed filters and empty result states are covered by feature tests.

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
This is an action count, **not the UC05 unread-notification count**.

### Buyer open-order badge

The My orders navigation item shows the number of the signed-in buyer's open orders: `pending`,
`accepted`, `in_progress`, and `delivered`. Completed and cancelled orders are closed outcomes,
so they do not inflate this count. The badge uses the same visual component as the Selling count,
but the two queries and meanings remain separate.

Buyer order-list rows show the listing photo on the left. A photo-less listing or a
broadcast-derived order uses its category icon in the same thumbnail space, so every filter has
a consistent visual anchor.

### Notification inbox (UC05)

- Every authenticated active account has a Notifications page; Unread is the default filter and
  All preserves read history.
- The bell badge counts database notification rows whose `read_at` is NULL. It does not replace
  the My orders, Selling, or Broadcast action counts because each number answers a different
  question.
- Opening a notification is POST because it changes `read_at`, then redirects to its current
  protected destination: matching request, buyer offer comparison, or seller incoming order.
- Notification ownership is enforced by loading through the signed-in user's relationship. A
  different user's UUID returns 404.
- Redirect destinations are selected from the known notification class on the server. A URL in
  stored JSON is never followed, and an unknown or stale record safely returns to the inbox.
- Mark all as read changes only the signed-in user's unread records. Notification text remains
  escaped by Blade.

### Emergency Broadcast design

- Buyer must choose a category. Description and proposed compensation are optional.
- Every broadcast expires after five minutes at database level.
- UC14 provides the buyer's own active/closed/expired list, creation form, detail page and live
  countdown. The browser never supplies owner, status or expiry.
- Queries treat `expires_at` as truth even before a scheduled job updates status.
- Targets are verified sellers who:
  - enabled `sellers.is_available`;
  - are not the buyer; and
  - have an available listing in that category.
- `sellers.is_available` controls broadcasts only. It never hides ordinary listings.
- Posting stores a Laravel database notification for every matching target seller. UC05 displays
  these records; web push is not installed.
- A seller cannot bid on their own broadcast.
- UC15 provides a seller-only Available work feed. It uses the same matching rule for the feed,
  response form, and POST action, so guessing a direct URL cannot bypass eligibility.
- Offers are sealed: sellers can see the response count but never another seller's price or
  message. The buyer's own request detail compares every offer cheapest-first with seller rating,
  message, price, and availability.
- Each seller has one response row and may revise it while pending/live. Revising updates that row,
  can clear the optional message, and does not create another buyer notification.
- Seller sets `proposed_price`; a buyer's optional compensation is only a suggestion.
- A first response stores a database notification for the buyer. The Broadcast navigation count is
  the number of live matching requests this seller has not answered, not an unread count.
- The five-minute deadline closes seller submissions and edits, not the buyer's choice. Offers
  received in time remain selectable after expiry so the buyer can wait for the complete window.
- Accepting one response locks the shared broadcast, then atomically declines the other pending
  offers, accepts the winner, closes the broadcast, creates one order at `accepted`, and stores a
  database notification for the winning seller.
- A broadcast offer prices the complete described emergency request, so the generated order has
  quantity `1`; seller, price, source, status, and quantity never come from acceptance form input.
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
- **Inactive sellers:** only verified seller accounts appear/order normally. Broadcast opt-out is a
  different flag and must not affect normal trade.
- **Route identifiers:** constrain numeric IDs so malformed strings return 404 rather than reaching
  typed controller arguments.
- **Search/filter input:** handle array-shaped or unknown input safely rather than throwing 500.
- **JavaScript text:** do not interpolate user-controlled listing titles into confirmation scripts.
- **CSRF/session:** all state-changing forms use POST + CSRF; login regenerates session IDs.
- **Notification redirects:** load the UUID through the recipient's relation and map known types
  to server-owned routes; never redirect to a URL supplied in notification JSON.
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
| Broadcast category via listings | A seller's offered categories already exist through listings, so another seller-category join table would duplicate data. |
| Web push is best-effort | Mobile battery optimisation can drop push; database notifications must remain the guaranteed layer and push is only a bonus channel. |
| Sealed single-round broadcast offers | A five-minute request is too short for multi-round bargaining. Each seller privately states one editable price, and the buyer chooses in UC16. |
| Final one-per-order reviews | A completed transaction earns one buyer review. No edit/delete flow prevents repeated rating manipulation, while ownership is derived through the order. |
| Separate notification and action counts | Unread rows record unseen events; order and broadcast badges record work currently waiting. Combining them would make one number have contradictory meanings. |
| Custom Blade admin area | Three defined admin use cases do not justify adding Filament's separate Tailwind/build stack; ordinary Laravel middleware, controllers and Blade remain readable and use the same tested domain models. |
| Student-only UC17 status actions | Administrators inspect all accounts but only Student status is managed; protecting Admin accounts prevents accidental lockout and matches “Manage User Accounts” as the student-trust use case. |
| Separate listing availability/moderation | `availability_status` expresses the seller's choice; `moderation_status` expresses the admin's decision. Combining them would let a seller undo moderation by pressing Resume. |
| Review moderation tombstone | Hiding instead of deleting preserves the order audit trail and one-review UNIQUE key, while visible rating queries omit abusive content. |
| Stable category slug on rename | The name may improve without invalidating old category links; slug collisions are handled when the category is first created. |
| Read-only Admin transaction monitoring | UC19 supports oversight and dispute evidence without giving an administrator a hidden way to rewrite buyer/seller decisions or financial state. |
| Order value is not revenue | It totals expected non-cancelled order value for monitoring only; payment occurs directly between students and no money belongs to the platform. |

---

## 9. Use cases and implementation status

There are **19 consolidated use cases; all 19 are built and tested**.

| UC | Use case | Status | Main implementation |
|---|---|---|---|
| UC01 | Register Account | ✅ | `Auth\RegisterController` |
| UC02 | Verify Email OTP | ✅ | `Auth\VerifyOtpController`, `EmailOtp` |
| UC03 | Log In | ✅ | `Auth\LoginController` |
| UC04 | Manage Profile | ✅ | `ProfileController` |
| UC05 | View Notifications | ✅ | `NotificationController`, unread/all inbox, safe open redirects, bell badge |
| UC06 | Browse & Search Listings | ✅ | `ListingController@index/show`; Buyer Home feed aligned |
| UC07 | Place Order | ✅ | `OrderController@store` |
| UC08 | Make Payment | ✅ | buyer `PaymentController` |
| UC09 | Track Order + cancel alternate flow | ✅ | `OrderController@index/show/cancel/confirmReceipt` |
| UC10 | Leave Review | ✅ | `ReviewController`, locked `Order::leaveReview()`, buyer form and shared summary |
| UC11 | Manage Listing | ✅ | `Seller\ListingController` |
| UC12 | Manage Incoming Order | ✅ | `Seller\OrderController` |
| UC13 | Verify Payment | ✅ | `Seller\PaymentController`, guarded Payment model |
| UC14 | Post Emergency Broadcast | ✅ | `BroadcastController`, `BroadcastPosted`, buyer list/create/detail UI |
| UC15 | Respond to Broadcast | ✅ | `BroadcastResponseController`, `BroadcastResponseReceived`, seller feed/offer UI |
| UC16 | Accept Broadcast Response | ✅ | `BroadcastAcceptanceController`, atomic `BroadcastResponse::accept()`, comparison UI |
| UC17 | Manage User Accounts | ✅ | Admin middleware, `Admin\UserController`, directory/profile/status transitions |
| UC18 | Moderate Marketplace Content | ✅ | Admin listing/review tombstones, category management, search/filter and restoration |
| UC19 | Monitor Transactions | ✅ | Admin dashboard, `Admin\TransactionController`, `Admin\BroadcastMonitorController`, read-only oversight |

Use-case relationships:

- UC01 **includes** UC02: registration always requires verification.
- UC10 **extends** UC09: review happens optionally after tracking reaches completed.
- UC16 **includes** UC07 behaviour: accepting a broadcast response creates the order.
- “Cancel Order” is an alternate UC09 flow, not a separate use case.

`include` means always; `extend` means optional/conditional.

### Next build order

1. Review Buyer 06 Confirm Order because its extra confirmation screen changes the current UC07
   direct-submit flow; do not introduce it as a silent styling change.
2. Continue visual alignment through the remaining use cases; when a prototype sketch is absent,
   extend its established theme without inventing new system behaviour.
3. Scheduled jobs: delivered-order completion after 60 minutes and lapsed broadcast expiry.

Do not mistake an existing model method for a completed use case. A use case is complete only
when its controller, authorization, routes, views, invalid paths, and tests exist.

---

## 10. Important model API

| Call | Contract |
|---|---|
| `Student::asBuyer()` | `firstOrCreate` buyer; call only from writes because GET must not create rows |
| `Student::asSeller()` | creates seller subtype when a valid QR is uploaded |
| `Order::fromListing(...)` | locks the listing, validates any option through it, and snapshots seller, selected option and price; request cannot choose a price |
| `Order::fromBroadcastResponse(...)` | creates broadcast-derived order at accepted |
| `Order::transitionTo(...)` | locks/reloads and is the only lifecycle gate |
| `Order::canBeCancelled()` | false after verified payment |
| `Order::decline()` | seller decline only from current pending state |
| `$order->needsSellerAction()` / query scope | one shared rule for badge, tabs, and filter |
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
| `Broadcast::raise(...)` | creates and refreshes so database defaults are available |
| `Broadcast::live()` / `lapsed()` | checks both status and expiry truth |
| `Broadcast::targetSellers()` | verified, opted-in, matching-listing sellers except buyer |
| `BroadcastResponse::place()` | guards dead request and self-bid |
| `BroadcastResponse::revise()` | edits seller's one pending response |
| `BroadcastResponse::accept()` | locks shared request; declines others, accepts winner, closes broadcast, creates one order atomically |

---

## 11. Completed fixes and lessons

These are resolved behaviours that must not regress:

| Earlier problem | Current protection |
|---|---|
| Project root exposed `.env` over HTTP | Laragon DocumentRoot points to `public/` |
| Five-minute broadcasts appeared eight hours long | App/database timezone pinned to Malaysia |
| OTP verification auto-logged-in and trapped user away from guest pages | Verification redirects to login with success message |
| Tailwind/Alpine style was difficult for the developer to explain | Rewritten to Blade + plain CSS + vanilla JS; no build step |
| Name/matric/email errors appeared too late | matching live validation plus authoritative server validation |
| Passwords could not be inspected | accessible show/hide toggles on register and login |
| Category model/relationship and explicit-key issues | corrected model relations and CTI explicit keys |
| Broadcast defaults absent on new models | use factory methods that refresh DB defaults |
| Broadcast expiration status update was blocked by fillable rules | direct guarded state assignment in model method |
| Seller-name search was missing | listing search includes `seller.user.name` while preserving category/availability |
| Broadcast opt-out incorrectly implied seller unavailable for ordinary sales | `is_available` now remains broadcast-only |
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
| Seller could undo an admin listing removal with Resume | independent moderation state blocks every seller mutation and all public/order/broadcast entry points |
| Deleting an abusive review would allow a replacement review | review is tombstoned, hidden and excluded from rating while UNIQUE(`order_id`) remains occupied |
| Category rename could break bookmarked links | update changes display fields but preserves the original generated slug |
| Administrator had no cross-system operational overview | UC19 dashboard and read-only order/payment/broadcast monitoring now expose accurate KPIs and evidence without adding mutation authority |
| A stale `active` broadcast looked live to an administrator | monitoring uses the semantic expiry time as well as the stored status |
| Numeric order/broadcast search could call an unavailable query helper | explicit primary-key comparison is used and regression-tested |
| Listing detail omitted the reputation evidence shown in the prototype | latest visible seller reviews are eagerly loaded with buyer identity; removed reviews stay hidden and no rating is stored redundantly |
| Desktop pages left excessive unused space beside the content | signed-in Buyer/Seller shells use 1200px, signed-in form shells use 900px, and Admin content fills the Grid column beside its flush-left sidebar |
| Admin user/listing tables showed too many rows at once | both directories now paginate at exactly 10 rows and retain active filters |
| One listing could not represent several seller-priced choices | normalized listing options drive a required buyer choice; the order snapshots its chosen label and database price |
| Old listing forms failed after adding pricing modes | a missing mode is treated as the original single-price form, preserving safe stale-tab submissions |
| UC19 order detail regression expected a missing boundary notice | the read-only administrator notice is restored and the full suite is green |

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
| Two stale offer-acceptance forms are submitted | first winner remains; second is refused; only one order exists |
| Seller is suspended after offering | acceptance is refused; request and response remain unchanged |
| Response window expires with offers | no new/edited offers; buyer may still select an offer received in time |
| Rating is 0, 6, 4.5, array-shaped, or absent | validation rejects it; no review row is created |
| Two stale review forms are submitted | first review remains final; second is refused without replacement |
| Buyer submits HTML/script text in review | Blade escapes it when buyer and seller read the review |

---

## 12. Test evidence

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
| `ManageProfileTest` | UC04 and upload safety | 16 |
| `BrowseListingsTest` | UC06 feed, empty state, search, category and N+1 ceiling | 15 |
| `PlaceOrderTest` | UC07 including listing choices, option ownership/snapshots, detail reputation, review visibility/escaping and price tampering | 15 |
| `TrackOrderTest` | UC09, ownership/IDOR, thumbnails and buyer open count | 18 |
| `MakePaymentTest` | UC08 and private receipt storage | 17 |
| `ManageListingTest` | UC11, single/multi-price validation, option replacement, ownership and RESTRICT deletion | 23 |
| `ManageIncomingOrderTest` | UC12 | 15 |
| `VerifyPaymentTest` | UC13, stale actions, rollback, badges and themed confirmation | 20 |
| `PostBroadcastTest` | UC14, expiry ownership, targeting, notification delivery and privacy | 11 |
| `RespondToBroadcastTest` | UC15 matching, sealed offers, editing, notification and direct-URL guards | 12 |
| `AcceptBroadcastResponseTest` | UC16 comparison, ownership, stale acceptance, exact order and winner notification | 11 |
| `LeaveReviewTest` | UC10 validation, ownership, finality, safe display and derived seller rating | 12 |
| `ViewNotificationsTest` | UC05 filters, badge, ownership, safe destinations, stale/unknown records and escaping | 13 |
| `ManageUserAccountsTest` | UC17 admin gate, 10-row pagination, search/filter, profile, transitions, stale forms and account protection | 13 |
| `ModerateMarketplaceContentTest` | UC18 admin gate, 10-row listing pagination, listing/review tombstones, rating, broadcast targeting, category CRUD and stale actions | 14 |
| `MonitorTransactionsTest` | UC19 dashboard KPIs, exact totals, order/payment filters, effective broadcast expiry, private evidence and read-only boundaries | 11 |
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
UC19 browser checks covered the dashboard, paginated order/payment table, broadcast monitor,
broadcast offer history and converted-order detail without changing development transaction state.
UC05 visual-alignment browser checks covered its desktop header, dependable-inbox panel, filter
tabs and zero-notification empty state. Populated rows for every implemented notification type are
covered by the focused feature suite.
Buyer 05 browser checks covered a populated seller-review page, live quantity change from 1 to 2
with RM0.10 changing exactly to RM0.20, and the paused-listing notice with no order form.
Shared-width browser checks covered Buyer Home, My Orders, Broadcast, Selling and Notifications at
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
| `farah@student.uitm.edu.my` | buyer + seller, broadcast opt-out |
| `nurul@student.uitm.edu.my` | unverified account gate |

Base seeder result after the 29 September reset: seven users, four categories, nine listings with
one unavailable, two options on `Campus Ride`, fourteen orders across all six statuses, all three
payment statuses, and three broadcasts. `Campus Ride` demonstrates “UiTM to Merlimau” at RM10 and
“UiTM to Melaka Sentral” at RM40. `PlaceholderMedia` draws harmless QR/receipt placeholders;
seeded QR images are not payable codes.

---

## 14. Known gaps

1. **Scheduled jobs are not built:**
   - delivered order older than 60 minutes → completed;
   - active broadcast past five minutes → expired status.
   Scopes exist, but no job/scheduler invokes them.
2. Responsive design is basic and desktop remains the primary FYP target.
3. `docs/stack-explained.md` and parts of `docs/data-model.html` are old brainstorming and may
   mention Tailwind or an earlier schema. Do not use them as implementation truth.

---

## 15. Reference documents and authority

| File | Role |
|---|---|
| `SystemContext.md` | single working agreement, current design, progress and known gaps |
| `database/migrations/` | authoritative schema/types/constraints |
| `routes/web.php` | authoritative application routes |
| `docs/web-prototype.html` | 26-screen desktop visual reference; not automatic feature approval |
| `docs/use-case-diagram.html` | use-case diagram and traceability; currently the most reliable old design document |
| `docs/data-model.html` | earlier diagram; verify against migrations |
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
- Do not store seller rating, accepted broadcast seller, order total, or payment amount redundantly.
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
