# SoSmart — Complete System Context

Last consolidated: **12 October 2026**
Current phase: **CSP650 development**  
Latest run (25 December 2026, after cancelling was blocked once a receipt is uploaded, on a temporary
MySQL 8.4 in four parallel parts): **417 tests, 2,359 assertions; all pass.**
Earlier run (25 December 2026, after the urgent request status module, on a temporary MySQL 8.4 in
four parallel parts): **414 tests, 2,349 assertions; all pass.** The two older failures were tests
that still expected hint sentences the user had removed on purpose from the review and urgent request
forms; the tests were updated on 25 December 2026.
Earlier run (25 December 2026, after cancelled urgent requests show as Cancelled, on a temporary
MySQL 8.4 in four parallel parts): **409 tests; 408 pass and the same 1 older failure described below.**
Previous run (23 December 2026, after product ratings on Browse and the removal of automatic
completion, on a temporary MySQL 8.4 in four parallel parts): **408 tests; 407 pass and the same 1 older failure described below.**
Previous result (19 December 2026, after matric-only registration, ID-only login, the
required Telegram link, Buy / Sell / Both roles and the 11 Telegram alerts): **405 tests, 2,165 assertions; 404 pass and 1
fails that already failed before this work (`FormErrorDisplayTest::test_a_failed_urgent_request_lists_each_problem_and_marks_the_category_cards`
expects the hint "Sellers see this price and accept it as it is.", which the page no longer shows);
75 routes (`route:list --except-vendor`)**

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

**ERD names adopted 14 December 2026 (the user's decision).** The database, code and screens now
use the names on the ERD. `listings` became **`items`** (`listing_options` → `item_options`), the
model `Listing` became `Item`, URLs `/listings/...` became `/items/...`, and screen text says
"item" instead of "listing". Every column took the ERD's camelCase name: `users.id` → `userID`,
`name` → `userName`, `email` → `userEmail`, `password` → `userPass`; `items.title` → `itemTitle`,
`orders.status` → `orderStatus`, and so on (full list in §5). Form field names match the columns,
so a request field, its validation rule and its column share one name. Migration
`2026_12_14_000001_rename_schema_to_erd_names` renames tables and columns in place (rows are
kept) and recreates every foreign key and CHECK under the new names; its `down()` restores the old
names. Laravel's own tables (`sessions`, `cache`, `jobs`, ...) and `remember_token` keep
framework names (so did `push_subscriptions` until it was dropped on 15 December 2026). Viva line: one vocabulary from ERD to table to class
means an examiner can trace any attribute from the diagram straight into the code. Earlier
migration file names are kept as they were because they record history.

**Phone notifications removed 15 December 2026 (the user's decision: "I no longer use it").**
Web Push is gone: the Profile setting, the three `/notifications/push/...` routes, the
`SendUrgentRequestPush` job, the push services and rules, `config/webpush.php`, the VAPID keys
in `.env`, the `minishlink/web-push` package and the `push_subscriptions` table (migration
`2026_12_15_000001_drop_push_subscriptions_table`; its `down()` recreates the table empty).
`public/service-worker.js` now only unregisters itself, so phones that installed the old worker
drop it on their next visit. Sellers find new requests in **Available work** and its navigation
count, which was always the guaranteed channel. Routes went from 70 to 67. The CSP650 report
still describes push and in-system notifications; that clash is for the user to settle.

**Supervisor review changes, 19 December 2026 (the user's decisions after consulting the
supervisor and lecturer).** Spec: `docs/superpowers/specs/2026-12-19-registration-roles-telegram-design.md`;
plan: `docs/superpowers/plans/2026-12-19-registration-roles-telegram.md`.
- **Telegram notifications (required).** Without notifications a buyer forgets an order or a
  seller misses one, and phones silence email, so a one-way SoSmart Telegram bot (BotFather)
  messages students. Linking is required: after the email OTP and login, `EnsureStudentIsSetUp`
  (middleware alias `setup`) sends any student without `users.telegramChatID` to **Connect
  Telegram** (`/setup/telegram`). The student opens `t.me/<bot>?start=<code>`, taps Start, then
  "I've pressed Start"; `App\Services\Telegram` reads `getUpdates` (no webhook, works on Laragon),
  saves the chat id and sends a welcome. Profile shows "Telegram connected" with **Send test
  message**. A 403 from Telegram (bot blocked) clears the chat id, so the student links again.
  `.env`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_REQUIRED` (default true; only
  `phpunit.xml` turns it off).
  Live check 19 December 2026: the user created the bot, linked a real phone through Connect
  Telegram, and the welcome message arrived.
- **Telegram alerts (phase 2, the user chose all 11, 19 December 2026).** `App\Services\TelegramAlerts`
  (singleton) words each alert as one line plus a link to the order page. To the seller: new
  order; buyer uploaded a receipt; buyer cancelled; buyer confirmed received; new matching urgent
  request (every matched seller). To the buyer: order accepted (pay now); declined; payment
  verified; receipt rejected; marked delivered (confirm received); urgent request accepted.
  Layout (25 December 2026, the user's design): an emoji and a capitalised heading, then short
  lines, then a blank line and "🔗 <link>", e.g. "🛒 NEW ORDER / Nasi lemak ayam - 2 from Arif. /
  Accept or decline it on SoSmart." `TelegramAlerts::compose()` builds every message; the welcome
  ("🎉 TELEGRAM CONNECTED") and test ("🔔 TEST MESSAGE") messages follow the same layout.
  Controllers call it only after the action succeeded; messages are queued and sent in
  `app()->terminating`, after the response, so a slow or down Telegram never slows or blocks an
  action, and each alert is sent once. Unlinked students are skipped. Timed reminders ("still not
  paid after N minutes") are not built: they need the scheduler. Note: links use `APP_URL`
  (`http://sosmart.test` locally), which a phone cannot open unless the site is served publicly.
  Live check 19 December 2026: the user linked three accounts to Telegram and every account
  received its alerts while running the order flow. Hosting is planned for later.
- **Matric-only registration.** The email field is gone: the address is always
  `<matricNo>@student.uitm.edu.my`, shown live under the matric field, and the OTP goes there.
- **ID-only login.** Students type their matric number, admins their staff ID (`loginID` field).
- **Buy / Sell / Both.** Registration asks "I want to: Buy / Sell / Both" (`roleChoice`). Buy
  creates a `buyers` row; Sell creates a `sellers` row without a QR; Both creates both. After
  Telegram, a Sell student must add the DuitNow QR on **Set up selling** (`/setup/selling`) or
  choose "I only want to buy"; Both is offered the step once and may skip it. Profile has
  **Buying** and **Selling** switches (`buyers.buyerActive`, `sellers.sellerActive`): one role must
  stay on, and a role cannot be turned off with unfinished orders (or, for buying, a live urgent
  request). Turning selling off hides the seller's items and urgent work; turning it on brings
  them back. Ordering and posting a request need buying on; they no longer create a buyer row
  silently. Past orders stay viewable. Viva line: a Student is a Buyer, a Seller or both, never
  neither ({overlapping, complete}), and roles change without deleting history.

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

The proposal mentioned Laravel 11. Development uses Laravel 13 because Laravel 11 had passed
its security-support window. This change has been flagged for supervisor awareness.

### Front-end rules

- No Tailwind, Alpine.js, SPA framework, Vite, `package.json`, or JavaScript build step, with
  **one scoped exception (1 December 2026, the user's decision):** the landing-page 3D
  flythrough uses Three.js from npm, bundled by Vite (`package.json`, `vite.config.js`, entry
  `resources/js/flythrough/main.js`, output `public/build/`, git-ignored). Only that bundle goes
  through Vite and is loaded with `@vite`; every other page keeps plain CSS/JS from `public/`
  with no build step. Viva line: a WebGL scene needs a 3D engine, and a bundler is the
  normal way to ship one; keeping it to a single entry point leaves the rest of the site
  readable without Node. Commands: `npm install`, then `npm run dev` (live reload) or
  `npm run build` (writes `public/build/`, needed before `@vite` works without the dev server).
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
item images and QR codes. Payment receipts are private and never use that public link.

To rehearse UC01/UC02 with a real student email (added 15 December 2026), run
`php artisan sosmart:free-account <10-digit matric>`. It refuses unless `APP_ENV` is `local`
(or `testing`). It parks the account rather than deleting it: the email becomes
`parkedN-<matric>@student.uitm.edu.my`, the matric `PN-<matric>`, its sessions are cleared,
and every order, payment, review and urgent request stays attached, so seller ratings survive.
The account behind 2025140555 (user 8) was parked as `parked1-` on 15 December 2026.
`php artisan sosmart:mail-test <address>` checks SMTP on its own.

Telegram for a demo (19 December 2026): link one account through Connect Telegram on your own
phone, then `php artisan sosmart:link-demo-telegram --from=<that matric>` links every student
account to the same chat (or pass a numeric chat id). Local/testing only. The seeder report now
prints each seeded name beside the ID to log in with.

Before a demonstration (added 15 December 2026), `php artisan sosmart:reset-demo` wipes every
item, option, order, payment, review and urgent request, deletes item photos and receipt files,
and seeds the demo catalogue again from `Database\Seeders\DemoMarketplace` (the same class
`DevelopmentSeeder` uses, so a fresh install and a reset give the same data). Users, categories
and QR codes are kept, so accounts registered by hand come back clean. It refuses unless
`APP_ENV` is `local` or `testing` and asks "Continue?" first (`--force` skips the question).
Ready-made upload files for the demo (two product photos, a sample receipt and a sample DuitNow
QR, all marked SAMPLE) are in `samples/`.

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
- **Speed:** OPcache must be on in Laragon's `php.ini` (`zend_extension=opcache`,
  `opcache.enable=1`, `opcache.revalidate_freq=0` so edits show on the next refresh). With it off,
  every request recompiles the framework (~230 ms before any app code). Backup of the earlier
  file: `php.ini.bak-2026-11-19` beside it.
- **Laravel Debugbar** (`barryvdh/laravel-debugbar` ^4.4, `require-dev`, added 15 December
  2026): a bar at the bottom of every page in the browser while `APP_DEBUG=true`. Its Views tab
  lists the Blade files a page rendered, Queries shows the SQL, and the Request/Route details
  name the controller method. `DEBUGBAR_EDITOR=vscode` makes the file icons open in VS Code. It
  stays off in tests (`APP_ENV=testing`) and adds only vendor routes (`/_debugbar/...`), so
  `route:list --except-vendor` is still 67. Before any public hosting, set `APP_DEBUG=false` and
  install with `composer install --no-dev`, or the bar would expose queries and file paths.
- Never run `php artisan optimize` / `config:cache` locally: with cached config,
  `php artisan test` ignores phpunit.xml's `sosmart_testing` database, so `RefreshDatabase` would
  wipe the development data.

---

- Hosting (24 December 2026, planned, not live): `docs/hostinger-deployment-guide.md` covers a shared
  Hostinger plan. Migrations use `DROP CONSTRAINT`, not the MySQL-only `DROP CHECK`, so they should also run on
  MariaDB (tested on MySQL 8.4.3 only). One Telegram bot is enough if accounts are not linked on both copies at once.

## 4. Code and visual style

### Stylesheet ownership

| File | Responsibility |
|---|---|
| `main.css` | reset, colour variables, wrappers, buttons, forms; loaded by both layouts |
| `header.css` | top bar, navigation links, user controls; loaded by both layouts |
| `components.css` | shared signed-in page furniture: headings, tabs, empty states, detail grids, panels, pagination, badge shapes |
| `app-nav.css` | details unique to the signed-in shell and flash messages |
| `stall.css` | the market-stall drawing (`partials/stall`), landing page only since 1 December 2026, including its full scene form: a real CSS 3D box (`.stall-view` camera holding the perspective, `.stall-scene` with `preserve-3d`: sloping roof and valance, side walls, four `.stall-post`s, lamp, view-only `.tag-card`s on strings on the back wall, `.stall-counter` with its flat top and ground shadow). The camera is fixed: the stall never moves with the mouse |
| `market-scene.css` | the pasar malam at dusk (`partials/market-scene`: sky, campus, canopy stalls, ground, string lights), its load sequence and the `.scene-stall` placement; loaded by the landing page, Log in, Register and Verify, whose host element has `class="market-scene" data-scene`. Moved by `public/js/market-scene.js` (parallax and tag swing; `home.js` keeps only the landing reveal) |
| `admin.css`, `auth.css`, `urgent_requests.css`, `home.css`, `items.css`, `orders.css`, `payments.css`, `profile.css`, `selling.css` | styles unique to one screen family (`notifications.css` was deleted with the inbox; the push-setting styles left `profile.css` with Web Push on 15 December 2026). The Admin dashboard's tiles, podium and plain-CSS charts are the `dash-*` block in `admin.css` |

If two signed-in screens need a rule, move it to `components.css`; if guest and signed-in pages
both need it, move it to `main.css`. Never load another screen's stylesheet merely to borrow a
class. Shared component **shape** belongs in shared CSS; status-specific colours belong to the
screen family that owns those statuses.

Layout widths are deliberately separate:

- `.wrapper-wide`: 1400px header/footer chrome;
- `.wrapper`: 1000px guest reading content, overridden to a 1200px prototype shell in `.app-page`;
- `.wrapper-medium`: 720px by default and 900px for signed-in forms; and
- Buyer Home's service feed: 20 items a page (`ItemController::PER_PAGE`, was 6 until
  15 December 2026, so the whole demo catalogue shows without paging), 1400px since 15 December 2026 (was 1200px), lined up with the
  header, so five 200px+ cards fit beside the category rail on a 1400px+ screen and four on a
  1366px laptop. The rail is a white sticky card, and a card's footer stacks the price (with its
  unit on the same line) above the seller's full name.

Text size: `html { font-size: 109.375% }` in `main.css` (15 December 2026) makes 1rem 17.5px
instead of 16px. Nearly every size is in rem, so every page grew about 9% together; small labels
at 0.7–0.8rem had read as 11–13px. A percentage keeps the browser's own text-size setting.

### Visual language

The “Manis” direction, chosen on 11 November 2026 with the supervisor's approval; the full
brief and token sheet are in `docs/design-brief.md` and the three candidate directions in
`docs/design-directions.html`. Rule of the design: the app is calm, and the Urgent Request
is the only loud thing.

- Purple `--pri #4b2a86` for actions, links, prices and the active tab
- Peach `--warm #ffe3d1` for "your move", avatars and the stall awning; an item without a photo
  shows its category's own colour pair (`.cat-*` in `main.css`, 23 November 2026)
- Pink-red `--urgent #e8274b` for the Urgent Request **only**
- Soft lilac page `--bg #f6f2fc` with **white cards that lift off it** (`--shadow-card`, stronger
  `--shadow-card-hover` on hover); white header with `--shadow-bar`; footer on `--base #efe8fa`;
  status filter tracks `#ece4f8`. Revised on 19 November 2026 from "white pages, border-only
  cards" because the all-white UI read as plain. `--r` 26px cards, pill buttons. Admin keeps its
  own `--cream-dark` workspace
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
  category, item pricing mode, review stars) take `has-error` on their fieldset and outline every
  card red until one is chosen (`:has(input:checked)`).
- Long forms (register, profile details, item create/edit, urgent request create) start with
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
  `.urgent-request-hero`, `.marketplace-shell`, `.item-breadcrumb` and `.subnav`.
- Sub-navigation appears only on an area's list pages (My items / Incoming orders; My
  requests / Available work). Pages put `partials/selling-nav` or `partials/urgent-request-nav` in
  `@section('subnav')` and `layouts/app` prints it under the header. It is drawn as underlined
  tabs (`.subnav` in `components.css`, amber `.subnav-urgent-request`) so it never looks like the
  filter pills; the current tab carries `aria-current="page"`. Detail pages use their back link
  instead. The items page heading is “My items” to match its tab.
- Phone width (checked at 390px and 360px): below 460px the main navigation hides its icons and
  shares the row equally so all four items fit; below 560px an order row's badge and price drop
  to their own line under the title.
- Signed-in Buyer/Seller pages use the prototype's 1200px shell rather than leaving a narrow
  1000px strip in the middle of a desktop screen. Admin keeps its sidebar flush left and lets the
  content column consume all remaining width; CSS Grid already supplies the sidebar offset.
- Motion rule (24 November 2026): the landing page may be theatrical; on app pages motion only
  answers what the student did. Shared pieces, all off or calmed under `prefers-reduced-motion`:
  - **Page transitions** (`main.css`, PAGE TRANSITIONS): `@view-transition { navigation: auto; }`
    blends every page into the next with no JavaScript. The header (`site-header`) and the phone
    tab bar (`tab-bar`) are named so they stay still. An item card's picture and the item
    page's picture both carry `view-transition-name: item-{id}` (inline style) and
    `view-transition-class: item-picture`, so the picture grows from card to page, cropped
    (`items.css`, PICTURE TRANSITION). A view-transition name must be unique on a page: never
    print the same item's card twice on one page. Unsupported browsers just load the page.
  - **Press feedback:** `.btn:active` and `.item-card:active` scale down slightly.
  - **Busy submit** (`public/js/submit-busy.js`, all three layouts): on a POST form the pressed
    button gets `.is-busy` (spinner, label hidden, same size) and `aria-disabled`, and a second
    submit of that form is refused, so a double tap cannot place an order or accept a request
    twice. The button is never `disabled`, because that would drop its name/value from the form
    data. A form's own handler runs first; if it cancels (the Decline `confirm()`), nothing is
    marked busy. `pageshow` clears the state when Back restores the page from memory.
  - **Dialogs** (`components.css`, `.modal`): rise and fade in with `@starting-style`.
  - **Urgent Request moment** (`urgent-requests.css`, `public/js/urgent-request-live.js`): the
    buyer's live page shows a dial, an SVG ring (`pathLength="100"`, so `stroke-dashoffset` is the
    percent of time used) that `urgent-request-countdown.js` empties every second, with two waves
    calling out behind it (faster in the final minute). While active the page carries
    `data-live-status="active"` and re-fetches itself every 5 s (only while the tab is visible);
    when the fetched copy is no longer active it reloads, so the buyer sees the acceptance without
    a new route or API. Accepted shows a purple **stamp** that lands once per request
    (`sessionStorage` key `urgent-stamp-{id}`). Active cards on My requests and Available work carry
    `partials/urgent-time-bar`, a CSS-only bar that drains over the seconds left. Confirming Accept
    buzzes an Android phone (`navigator.vibrate(40)`; browsers allow it only after a tap).
  - **Order lights** (`partials/order-lights`, `orders.css` ORDER LIGHTS): an order's progress is
    a string of five pasar malam bulbs on a sagging wire (Placed, Accepted, Paid, Delivered, Done),
    the same lights as the landing page. Reached stages are lit; the current one breathes (peach
    when it is the reader's move, `is-yours`); Completed lights all five and sends one sweep of
    light along; Cancelled is a dark, dashed string. Bulbs come on one after another on load.
    Times show only for stages the database records (`orderDate`, `payments.paymentVerifiedAt`,
    `orderDeliveredAt`): never invented for Accepted or Done. `partials/order-head` uses the full
    string (replacing the five-segment bar) and keeps the "Step n of 5" text, which is what
    screen readers get (the lights are `aria-hidden`). Both order lists show a mini string
    (`mini => true`) under each row's badge; both list queries already eager-load `payment`.
  - **Empty scenes** (`partials/empty-scene`, `components.css` EMPTY SCENES): each student empty
    state opens on a small pasar malam drawing with one slow movement: `bag` (My orders, a plastic
    takeaway bag stirring), `stall` (My items, bare hooks, swinging lamp), `bell` (Incoming
    orders, a service bell that dings every 5 s), `tag` (no search results, a blank "RM ?" tag
    swinging) and `megaphone` (My requests / Available work, asleep, z's floating). Pink-red only
    in the megaphone. Admin empty states stay plain.
- **Header stacking** (`header.css`, `.site-header { position: relative; z-index: 60 }`): the
  header's `view-transition-name` makes it its own stacking context, which trapped the phone tab
  bar's `z-index: 50` inside it, so item cards scrolled over the tabs and took their taps. The
  header now sits above page layers (above the pinned Place order 30 and urgent submit 40, below
  the skip link 100).
- **Log in, Register, Verify in the market** (`auth.css`): the form card stands alone, centred
  (`auth-shell-single`), in the pasar malam scene. **No stall on Log in or Register** (removed
  1 December 2026 at the user's request, with the roof sign and its `stall-sign.js`); they keep
  the live count line in the card (`.auth-live`, from `Stall::counts()`). Clicking into a form
  widens the lamp glows (pure CSS, `:has(.auth-card:focus-within)`). The string lights hang
  behind the form here so no bulb sits on a field.
- **The landing stall in 3D** (`stall.css`, rebuilt 1 December 2026): the stall is a real CSS 3D
  box facing the visitor, so it matches the front-on scene (the 23 November version was *turned*
  16deg and read as a billboard; this one is not turned, its depth comes from one-point
  perspective). The back wall with the tags stays flat at z = 0 so text stays sharp; the roof is
  hinged at the wall's top and swung forward by `atan2(--d, --drop)` (length `hypot()`), the
  valance turned back to hang straight, side walls cut along the roof's slope, front posts just
  behind the valance, so nothing can poke through the roof (the bug that started this). The eye
  (`perspective-origin: 50% 22%` on `.stall-view`) is fixed: the stall does not move with the
  mouse; only the tags and lamp swing (`--swing`, pushed by mouse and scroll speed).
  On load the roof swings up from hanging like a shutter (`roof-open`). **Tags are view only**
  (`.tag-card`, no link, no hover): picking an item from the stall would be a new use case.
- **Landing hero layout** (`home.css`, 1 December 2026): copy on the left, the stall on the right,
  a bit bigger than before (hero wrapper 1240px, columns 0.86fr / 1.14fr, so the stall is about
  650px wide on a laptop). A scroll **flythrough** was built and then dropped the same day at the
  user's request; the hero is one screen again.
- **3D campus flythrough, in progress** (started 1 December 2026, new spec: Three.js
  camera flight from a phone full of group-chat noise to the Urgent Request handoff, ending on the
  hero; first built with a notice board, retold the same day, see below).
  Built step by step on a **development-only page**, `/dev/flythrough` (route registered only
  when `APP_ENV=local`; `FlythroughDevPageTest` checks it is absent elsewhere), so the live
  landing page is untouched until the flythrough replaces it. **Step 1 (done):** primitive-shape
  blockout (`resources/js/flythrough/scene.js`: board, flyers, cafeteria, library, hostel, bus stop,
  roads, 70 instanced cone trees, handoff phone), the camera and look-target Catmull-Rom
  splines (`cameraPath.js`, one `KEYFRAMES` table: `at` / `cam` / `look`; a monotone cubic map makes
  each keyframe land exactly at its `at`), act/beat ranges (`timeline.js`), and `?debug=1`
  tools (`debug.js`, loaded only in debug: both splines drawn, keyframe/overlay/place labels,
  0–1 slider, keyframe jumps, orbitable overview camera, copy-view-as-keyframe). `?p=0.42` opens
  at a progress. Page CSS: `public/css/flythrough.css`. **Stage 2 (done):** scroll drives the
  camera (`scroll.js`: Lenis smooth scroll, ScrollTrigger pins the stage for 5 screens, about
  600vh, `scrub: 1` on a proxy tween; GSAP's ticker is the one clock for Lenis and the frame loop).
  `timeline.js` DWELLS make the story slow down around the notice board, card landing, beacon
  launch and handoff: a pacing table built from a smooth "scroll cost" bump per dwell, read with
  `scrollToStory()` / `storyToScroll()` (about 2.5 × slower at a dwell than between).
  `main.js` then damps toward it (0.06 per 60 fps frame). Debug: the slider sets story
  progress and takes control ("Control: Slider"); any real scroll hands it back; `?p=` opens with
  the slider in control; the overview camera adds `data-lenis-prevent` so the wheel zooms instead
  of scrolling (`SCRUB_SECONDS` set to 0.3 by the user). **Stage 3 (done), Acts 1–2:**
  `textures.js` paints canvas textures in Inter (cork grain with torn corners and pin holes, the
  "PAPAN KENYATAAN" name plate, nine paper flyers with tear-off tabs, the cream/green service
  cards and a soft glow); `flyers.js` pins the flyers to the board (one InstancedMesh of pins,
  a shadow under each) and moves the four story flyers from story progress only: curl around the
  pin (peel), flutter up a Catmull-Rom curve into a row above the board while the paper
  crossfades into an always-facing card Sprite with a glow flash (rise), then fly an arc to
  their building and show a tether line to the roof (drift): Food runner → cafeteria, Print & bind
  → library, Used textbooks → hostel, Ride to KL → bus stop. Timings are `FLYER_FLIGHT` in
  `timeline.js`; cards bob with the scroll, not a timer, so they are still when the page is.
  `overlays.js` fades and slides the Act 1–2 lines (`OVERLAY_BEATS` with `at` and `hold`) on a
  cream glass panel, plus a "Scroll to explore" cue that leaves at story 0.02; Act 3 lines wait
  for Stage 4 (`BUILT_UNTIL`). Camera keyframes 0.25–0.42 were redrawn to follow the flyers
  (new 0.29 "Flyers peel off" and 0.37 "Now in one place"). **Stage 4 (done), Act 3:**
  `lighting.js` blends five times of day by story progress (late afternoon → golden → sunset at
  0.48 → dusk at 0.56 → deep green-blue night from 0.63): background, `FogExp2` colour and density,
  hemisphere and sun colours, strengths and sun position; `nightAmount()` (0.52–0.63) dims the
  daytime cards and darkens the window glass. `urgent.js` (timings in `timeline.js` `URGENT`):
  24 instanced hostel windows, one of which lights amber with a glow; the hostel's goods card
  crossfades into an amber Urgent Request card ("Food to Block B", RM6, "4:59 left", "First to
  accept gets it") that climbs 10 m on an additive beam; two additive rings spread 50 m from the
  hostel; seven instanced student markers appear as night falls and light up when the first
  ring's radius passes their distance from the hostel (so scrolling back unlights them in
  reverse); Aina's marker by the cafeteria brightens, an "Aina accepted ✓" tag appears and the
  card switches to its accepted version ("✓ Accepted", "Aina is on the way", "Order created")
  while the others dim (first seller wins); Aina then walks a Catmull-Rom path down the main road
  and hostel drive while a two-layer amber `TubeGeometry` trail is revealed with `setDrawRange`.
  Cards and effects ignore the fog (`fog: false`); the debug overview turns the fog off while it
  renders. Act 3 overlay lines are on (`BUILT_UNTIL` 0.9). **Stage 5 (done), the ending:**
  `ending.js` builds the handoff phone (moved out of `scene.js`, now at chest height 1.15 m) with a
  canvas screen (`phoneScreenTexture`: SoSmart, "Your request, Block B", the accepted order card)
  whose middle band (`PHONE_CLEAR_TOP`–`PHONE_CLEAR_BOTTOM`) is plain `HERO_GREEN` `#173f2a`, and a
  dark, night-lit buyer holding it (the glowing marker washed out the push-in). Camera keyframes
  0.95 (straight on, 1.8 m), 0.985 (3.7 cm) and 1.00 (2 cm). Each frame `ending.js` projects the
  clear band's corners through the camera; once the band covers the whole window it adds
  `is-covering` to the Blade hero (same green, so the switch is invisible), then fades its three
  `data-fly-hero-part`s in over story 0.986–1.0; `inert` keeps the buttons out of the Tab order
  until they are visible, and `main.js` stops drawing the 3D scene while the hero covers it.
  The hero is real Blade HTML inside the stage (visible without JavaScript; hidden only while
  `data-flying` is on the stage): "The UiTM marketplace, run by students.", the lead about DuitNow
  QR and five-minute Urgent Requests (first matching seller to accept gets the order), "Browse
  Marketplace" (`route('browse')`) and "Post a Request" (`route('urgent-requests.create')`), three
  facts, and the accepted order as an HTML card (hidden under 600px so the hero fits one phone
  screen). `END_HOLD` (0.08, `timeline.js`) keeps story 1 for the last part of the pinned scroll
  (now 5.5 screens) so the hero is finished and still before the stage unpins into a green
  footer. Also: the flyer → card change was slowed (new "Flyers become cards" dwell at 0.315,
  `riseLength` 0.06, morph over 25–85% of the climb, the paper shrinking behind the card), Aina's
  glow settles after she arrives, and the canvas's `touch-action: none` (which stopped phones
  scrolling the page) now applies only while the debug overview is on. **Story retold to match the
  CSP650 problem statement (same day):** the notice board and paper flyers were wrong (the real
  problem is Telegram group chats), so Acts 1–2 now show problem (a), services buried in group
  chats; the cards carry problem (b), trust; the tracker over Aina carries problem (c), order
  status. `scene.js` has a wooden picnic table at the origin (`TABLE_TOP` 0.76, planked
  `woodTexture` on its top) instead of the board; `phone.js` is the one phone model, used by the
  opening and by `ending.js`. `chats.js` (replaces `flyers.js`) puts a phone on the table showing a
  "UiTM Jual Beli" group chat (`phoneHeaderTexture` plus a tall `phoneChatTexture` whose window
  slides down with the story, `CHAT_FLOW.phonePxPerStory`): the buyer's own "Ada food runner tak
  sekarang? Urgent" is pushed off the top by spam and outsiders' loan and job scams (masked
  numbers) by about 0.11. Four group chats then float over the field (Food Runner Kampus, UiTM
  Jual Beli, Print & Services, Tumpang UiTM): every bubble and group-name pill is packed into one
  canvas atlas (`chatAtlas`) and drawn as one mesh (one draw call), scrolled upward on a loop by
  story progress (`chatTravel`: steady, easing to a stop at 0.255) with per-vertex alpha fading
  at the column ends. The four useful posts ride in those chats, glow green as they lift out
  (`POST_FLIGHT`, staggered from 0.255), flip edge-on into their cards mid-flight (a flip, not a
  crossfade, so two texts never overlap), gather in the row and fly to their buildings as before,
  while the chatter fades out (0.285–0.358). Cards (`cardTexture`) now show the seller with a
  green "✓ Verified student" badge and a star rating. In Act 3 the "Aina accepted ✓" tag became
  an order tracker sprite (`trackerTexture`, one picture per step): Accepted 0.685, Paid 0.715,
  In progress 0.735, Delivered 0.855 (the buyer's real order steps), with a small pop as each
  ticks; it fades in after the "Send an Urgent Request." line and out at 0.88–0.90. The handoff
  phone screen now shows the delivered order with the same four steps; the 0.78 line moved to
  the bottom right (`place: 'bottom-right'`) so it does not cover the tracker. Story lines: 0.05
  "Buried in group chats.", 0.45 "…from verified UiTM students.", 0.78 "On the way. Track every
  step." (0.35, 0.55, 0.65 unchanged). Camera keyframes 0.00–0.33 were redrawn (looking down at
  the phone, tilting up to the chats; the opening looks at far points so the tilt is even). Hero:
  lead says "verified UiTM students"; the three facts map to the three problems ("Search by
  category, not by scrolling chats", "Verified UiTM students, rated by buyers", "Every order step
  tracked"); the HTML order card shows "✓ Delivered", the verified seller and rating, and the
  four ticked steps. **Account bar** (2 December 2026, after a tester asked how a returning
  student logs in without scrolling the whole story): a fixed bar over the whole film
  (`.fly-bar` in the Blade page), two frosted cream pills, the SoSmart logo and name on the left
  (not a link: this is the home page), Log in and Register on the right ("Go to Marketplace"
  when signed in). It never moves or hides: hiding it on scroll-down and showing it on
  scroll-up would mean rewinding the story to find it. It is first in the page, so the first
  Tab is Log in. Register glows amber once while the 0.45 "verified UiTM students" line is up
  (`accountBar.js`, `REGISTER_GLOW` in `timeline.js`), because registering with a UiTM email is
  what verifies a student. "Skip intro" sits beside "Scroll to explore" and leaves with it;
  it jumps the page to the end of the flight in one step (`jumpToEnd` in `scroll.js` finishes
  the scrub, and `main.js` snaps the damped progress, so the film never plays in
  fast-forward). The hero then fades in over the last frame (CSS `[data-skipped]`), and focus
  moves to the hero title. The hero's top padding (84px) clears the bar; screens under 720px
  tall drop the hero's own "SoSmart" line, and phones that short also drop the three facts.
  **Stage 6 (done, 8 December 2026), models, materials, reduced motion, profiling:**
  the blockout became low-poly models built in code in `scene.js` (the user chose code over
  downloaded model packs): an open-sided "KAFE SISWA" under a zinc roof with red and blue
  plastic stools, a "PERPUSTAKAAN" library on a podium under a tiled hip roof, hostel "BLOK B"
  with window hoods, floor bands, an entrance canopy, a stair tower and roof water tanks, a
  bus shelter, rain trees and coconut palms, dashed road lines, pavements, and street lamps on
  the far side of each road from the camera (on the near side they stood in the 0.70–0.84
  shots). Every static piece is painted with vertex colours and merged into one mesh
  (`createPainter`), so the campus is one draw call; signs (`signTexture` in `textures.js`,
  painted at the board's own shape) and the night lights are separate. Lamp bulbs and the
  kafe's bulbs warm up with `nightAmount`, with one `Points` glow. The hostel front stays at
  z −45 with the 24 panes `urgent.js` lights, and roof heights still match the card tethers.
  Material fix: the trail looked lemon because its additive glow tube added over the amber
  core; the core now draws after the glow (`renderOrder`). **Reduced motion**
  (`prefers-reduced-motion`): no Lenis, no glide; the scroll picks one of eight `STILLS`
  (`timeline.js`, one per story line, the last is the hero), the camera cuts there and the
  canvas fades in from green (`[data-stills]` in `flythrough.css`). **Profiling:** the frame
  loop skips drawing when the story and window size have not changed (an idle page drew
  every frame before), and `warmUp()` in `main.js` draws everything once after the first
  update, so shaders and uploads no longer stall the frame when the campus first appears.
  `gable()` uses a three-sided cylinder instead of `ExtrudeGeometry` (16 kB smaller bundle).
  Still open: framing for narrow phones (the order tracker and the row of cards are cut at
  390px). **The homepage is exempt from the house rules** (user, 1 December
  2026): Vite is allowed there and it uses its own "Campus Bloom" look (green/amber/cream, Inter)
  instead of the Manis tokens. **Kept off `/` until the final FYP presentation** (not shown at the
  progress presentation). The camera's near plane follows the shot (`fitNearPlane` in `main.js`:
  a tenth of the distance to the look target, 5 mm–10 cm), so the last keyframe can sit 3 cm from
  the phone and fill any window shape while wide shots keep their depth precision.
- **Trader card** (`partials/trader-card`, `profile.css` TRADER CARD, `public/js/trader-card.js`):
  the profile opens on a campus trader card hanging from a lanyard clip: purple laminate with the
  stall's awning along its top, initials in the photo spot, name, matric number and UiTM email.
  Sellers see "Campus trader" and three figures worked out on request in `ProfileController@edit`
  (live items via `items()->available()`, `averageRating()`, `reviewCount()`; nothing
  stored) plus Urgent requests On/Off; buyers see "Campus buyer" and an invitation to upload a QR.
  The DuitNow QR is clipped to the card's side with a paper clip (the Selling panel keeps the text
  status only); without one, a dashed slot links to `#qr_code`. On load the card drops onto its
  lanyard and a laminate shine sweeps once; editing the name updates the card's name and initials
  live (textContent) and the shine runs again after typing pauses. Reduced motion: still card.
- **Scrollbar gutter** (`main.css`, `html { scrollbar-gutter: stable; }`): Windows scrollbars take
  ~16px, so a long page (Home) was narrower than a short one (Urgent) and the centred main
  navigation jumped about 8px between them. The gutter is now always reserved.

### Current prototype alignment

- Auth screens 01 Login, 02 Register, and 03 OTP Verification are accepted as they are.
- Buyer 04 Home — Service Feed is implemented from `docs/web-prototype.html`: Home navigation,
  desktop category rail, responsive horizontal category row, “Available now” feed, seller-aware
  search, category-labelled item media, seller initials, ratings, and price cards.
- The in-app Notifications inbox (old UC05) was **removed on 27 October 2026** with the bell link,
  unread badge and `notifications` table. The phone-notification (Web Push) setting that replaced
  it was removed on 15 December 2026.
- The shared guest, signed-in and Admin headers use the combined marketplace/urgent request image mark
  with the “SoSmart” name on its right. Every brand link returns to the landing page `/` (the
  stall); signed in, the Home tab is the way to the `/browse` feed (changed 23 November 2026 at the
  user's request).
- The Urgent Request panel links to the working UC14 five-minute request form. Urgent request
  screens use stronger amber styling and a dedicated navigation item.
- Prototype-only Lowest price / Highest rated controls were omitted because their behaviour has
  not been designed or tested. A visual mock-up is not permission to invent a live feature.
- Buyer 05 Item Detail now follows the prototype with a category breadcrumb, large item
  media, availability/rating pills, description, reviews and a sticky price/seller/order panel.
  The review section shows only this item's reviews (15 December 2026): "Reviews of this item"
  (latest three, with the item's own average; the pill under the title is this item's rating
  too). Reviews of the seller's other items are not shown, by the user's decision: an earlier
  mixed "Seller reviews" list put nasi lemak reviews under the Weekend Airport Run, and a short-
  lived "More reviews of <seller>" section was removed the same day. The seller's overall
  rating stays in the seller box beside the price. Own, paused and unavailable states replace the form with an accurate
  contextual notice. Removed reviews never appear or contribute to the derived rating.
- **Product rating on Browse (23 December 2026, lecturer's comment).** The star on a Browse card is
  now that product's own average (`Item::reviews()`), not the seller's; a new product of a rated
  seller says "No reviews yet". The item page's seller box labels its star "Seller rating". Reviews
  of urgent request orders have no item, so they count only towards the seller rating. Viva line: the
  star sits beside the product, so it must describe the product.
- **Buyer 06 Confirm Order was dropped (25 December 2026, the user's decision).** The prototype shows
  a separate confirmation page; the system creates the pending order straight from the item page
  (UC10 Place Order), which already takes the quantity and notes. Do not re-propose it. Viva line: no
  money moves when an order is placed, and the buyer can still cancel until they upload a receipt.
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
| A 3D stall part pokes through another, or the stall goes flat | Build it in one `preserve-3d` box so the browser sorts depth; never put `opacity`, `filter`, `clip-path` or `overflow` on `.stall-scene`, the roof or the counter (any of them flattens the 3D) |

---

## 5. Finalised database design

There are **12 domain tables** (the `notifications` table was dropped on 27 October 2026 by
`2026_10_27_000002_drop_notifications_table`, and `broadcast_responses` on 12 November 2026 by
`2026_11_12_000001_replace_broadcast_offers_with_direct_accept`). Laravel also maintains infrastructure tables such as `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, and `sessions`.
Migrations are authoritative for types and constraints.

`push_subscriptions` (Web Push devices) was dropped on 15 December 2026 with the phone
notification feature (top of file).

### Class Table Inheritance

```text
users ──┬── students ──┬── buyers
        │              └── sellers      {overlapping}
        └── admins                      {disjoint from students}
```

Every child shares its parent's primary-key value:

```text
users.userID = students.studentID = buyers.buyerID = sellers.sellerID
users.userID = admins.adminID
```

So each subclass table has one key column that is both its PK and its FK (shown as "PK, FK" on
the ERD); there is no separate `userID` column on `students` or `admins`.

Registration creates `users` and `students` together, plus `buyers` for Buy or Both and a
`sellers` row without a QR for Sell or Both (19 December 2026). A buyer becomes a seller later by
uploading a DuitNow QR (UC06); a seller becomes a buyer with Profile > Start buying. Admins have no
`students` row, so they cannot buy or sell. The specialization is overlapping and complete: a
student is always a Buyer, a Seller or both, and `buyerActive` / `sellerActive` switch a role off
without deleting its row.

### Tables and columns

| Table | Final columns |
|---|---|
| `users` | `userID` PK; `userName`; `userEmail` UNIQUE; `userVerifiedAt` NULL; `userPass` (hashed; `User::$authPasswordName`); `role` enum(student,admin) default student; `accountStatus` enum(unverified,verified,suspended) default unverified; `telegramChatID` VARCHAR(32) NULL, not unique (19 Dec 2026); `remember_token` NULL |
| `students` | `studentID` PK/FK → users.userID CASCADE; `matricNo` VARCHAR(15) UNIQUE |
| `buyers` | `buyerID` PK/FK → students.studentID CASCADE; `defaultLocation` NULL; `deliveryNotes` NULL; `buyerActive` BOOLEAN default true (19 Dec 2026) |
| `sellers` | `sellerID` PK/FK → students.studentID CASCADE; `qrCodePath` NULL; `isAvailable` BOOLEAN default true; `sellerActive` BOOLEAN default true (19 Dec 2026) |
| `admins` | `adminID` PK/FK → users.userID CASCADE; `staffID` VARCHAR(50) UNIQUE |
| `categories` | `categoryID` PK; `categoryName` VARCHAR(100); `categorySlug` VARCHAR(100) UNIQUE; `categoryIcon` VARCHAR(50) NULL; `categoryType` enum(service,product) default service |
| `items` | `itemID` PK; `sellerID` FK → sellers CASCADE; `categoryID` FK → categories RESTRICT; `itemTitle` VARCHAR(150); `itemDesc`; `itemPrice` DECIMAL(8,2); `itemPriceUnit` VARCHAR(30) NULL; `itemImage` NULL; `availabilityStatus` enum(available,unavailable) default available; `moderationStatus` enum(visible,removed) default visible; `itemDeletedAt` TIMESTAMP NULL (seller soft delete; `Item::DELETED_AT`) |
| `item_options` | `itemOptionID` PK; `itemID` FK → items CASCADE; `optionName` VARCHAR(100); `optionPrice` DECIMAL(8,2); UNIQUE(`itemID`, `optionName`) |
| `urgent_requests` | `urgentReqID` PK; `buyerID` FK → buyers CASCADE; `categoryID` FK → categories RESTRICT; `urgentReqDesc` NULL; `urgentReqCompensation` DECIMAL(8,2) NULL in the schema but required by the application since 12 November 2026 (the buyer's fixed price; older rows may be NULL); `urgentReqStatus` enum(active,accepted,expired) default active, where accepted = a seller accepted (it was `closed` until migration `2026_12_25_000001_rename_closed_urgent_requests_to_accepted`); `urgentReqExpiresAt` default NOW()+5 minutes |
| `orders` | `orderID` PK; `buyerID` FK → buyers RESTRICT; `sellerID` FK → sellers RESTRICT; `itemID` FK NULL RESTRICT; `urgentReqID` FK NULL UNIQUE RESTRICT; `orderQuantity` default 1; `agreedPrice` DECIMAL(8,2); `selectedOption` VARCHAR(100) NULL; `orderNotes` NULL; `orderStatus` enum(pending,accepted,in_progress,delivered,completed,cancelled) default pending; `orderDate` default NOW(); `orderDeliveredAt` NULL |
| `payments` | `paymentID` PK; `orderID` FK UNIQUE CASCADE; `receiptPath`; `paymentStatus` enum(pending,verified,rejected) default pending; `paymentVerifiedAt` NULL; **no amount**. An order has zero or one payment: the row appears when the buyer uploads a receipt |
| `reviews` | `reviewID` PK; `orderID` FK UNIQUE CASCADE; `reviewRating` TINYINT; `reviewDesc` NULL; `reviewDate` default NOW(); `reviewStatus` enum(visible,removed) default visible (admin moderation) |

Form fields use the same names (`itemTitle`, `orderQuantity`, `reviewRating`, `userEmail`,
`userPass` + `userPass_confirmation`, `options[n][optionName]`, `itemOptionID`, ...). Login calls
`Auth::attempt(['userEmail' => ..., 'password' => ...])`: the `password` key is Laravel's fixed
name for the typed password, and `getAuthPasswordName()` points it at `userPass`. `withAvg('reviews',
'reviewRating')` is read as `reviews_avg_reviewrating` (Laravel lower-cases the alias).

The application does not offer “Keep me logged in,” although Laravel's nullable
`remember_token` column remains in the users migration as framework infrastructure.

### Database rules that must not be removed

1. An order has exactly one source:
   `CHECK ((itemID IS NULL) <> (urgentReqID IS NULL))`.
2. `reviews.reviewRating` is constrained to 1–5 (`reviews_rating_range`).
3. `reviews.orderID` is UNIQUE: one review per order.
4. `payments.orderID` is UNIQUE: an order has at most one payment (0..1 on the ERD).
5. `orders.urgentReqID` is UNIQUE: one urgent request becomes at most one order. MySQL
   allows many NULLs in a UNIQUE column, so item orders are unaffected. This backs up the
   row lock in `UrgentRequest::acceptBy()`.
6. `item_options` has UNIQUE(`itemID`, `optionName`): one item cannot repeat a buyer-choice
   label. MySQL's normal case-insensitive collation and matching validation reject case-only copies.

Delete behaviour expresses UML ownership:

- **CASCADE = composition:** dependent subtype rows, item options, payments, and reviews disappear
  with their parent.
- **RESTRICT = aggregation/history protection:** a referenced category, item, buyer, seller,
  or urgent request cannot be deleted while an order needs it.
- **Soft delete = seller withdrawal:** a seller's Delete stamps `items.itemDeletedAt` instead of
  removing the row, so it is allowed even when orders exist. Laravel `SoftDeletes` hides the row
  from Browse, detail, ordering, the seller's list, urgent request matching and the admin directory;
  `Order::item()` and `Category::items()` use `withTrashed()` so orders keep their record
  and a category used only by deleted items stays protected.

### Deliberately derived, never stored

| Value | Source | Reason |
|---|---|---|
| Seller rating | average reviews through the seller's orders | a stored rating would drift from its reviews |
| Product rating | average visible reviews through the item's orders (`Item::reviews()`) | same reason; shown on Browse cards and the item page |
| Accepted urgent request seller | the seller on the order created from it (`orders.urgentReqID`) | no duplicate `urgent_requests.accepted_by` state |
| Order total | `orderQuantity × agreedPrice` via `bcmul` | exact and already derivable |
| Payment amount | order total | buyer never types an amount into SoSmart |

### Timestamps

Domain models have `public $timestamps = false`; do not add generic Eloquent
`created_at`/`updated_at` columns (the only table that had them, `notifications`, was dropped).
Meaningful times have explicit names: `userVerifiedAt`, `orderDate`, `orderDeliveredAt`,
`paymentVerifiedAt`, `reviewDate`, `urgentReqExpiresAt`, and the item tombstone `itemDeletedAt`.

---

## 6. Core flows and state rules

### Registration, OTP, and login

- Registration asks for name, matric number, password and Buy / Sell / Both; there is no email
  field. The email is `<matricNo>@student.uitm.edu.my` (19 December 2026); any posted
  `userEmail` is ignored.
- Name: letters/marks/spaces and selected name punctuation; no digits.
- Matric number: exactly 10 digits at validation time and unique.
- `roleChoice`: required, one of buy, sell, both.
- Password: at least eight characters with at least one letter and one number; confirmation must match.
- Registration creates user + student + the chosen role rows atomically.
- OTP is six digits, generated with `random_int`, stored hashed in cache for 10 minutes, and
  destroyed after success or five wrong attempts.
- Successful OTP verification redirects to login with “Account verified. You may log in.”;
  it does not auto-login.
- Login is by ID only (`loginID`): ten digits look up `students.matricNo`, anything else
  `admins.staffID`. One message ("Those details do not match our records.") covers an unknown ID
  and a wrong password. An email is not accepted.
- Login uses no remember-me option, regenerates the session ID, blocks suspended accounts,
  and redirects unverified accounts back to OTP.
- After login, `EnsureStudentIsSetUp` sends a student to Connect Telegram (no chat id) and then to
  Set up selling (no usable role) before any marketplace page.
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
- Administrative verification sets both `accountStatus` and `userVerifiedAt`; reactivation
  restores Verified status (the action was called Reinstate until 15 December 2026; route
  `admin.users.reactivate`, `User::reactivateByAdmin()`). Suspension preserves transaction history and ends an existing
  student's session on its next protected request through `EnsureAccountIsActive`.
- Admin accounts cannot be changed through UC17, preventing self-suspension or one administrator
  disabling another. Add User and identity editing are outside this use case.
- **Suspension waits for open orders (10 December 2026).** A student who is buyer or seller on any
  `pending`, `accepted`, `in_progress` or `delivered` order cannot be suspended
  (`User::suspensionBlockReason()`, checked by `suspendByAdmin()` after the account row is locked).
  Suspension ends the session, so such an order would stall at that student's next step: a paid
  order nobody delivers, a delivered order nobody confirms. The profile shows a hanging "on hold"
  tag (`admin/partials/action-on-hold`) with the count and a link to the student's orders instead
  of the Suspend button. Verify and Reactivate are not restricted. `Order::fromItem()` and
  `UrgentRequest::acceptBy()` share-lock both parties' account rows (`Order::lockParties()`), so an
  order cannot be created between the count and the save; a buyer suspended mid-checkout is refused
  with `REFUSED_BUYER_INACTIVE`. Trade-off accepted: a misbehaving student with open orders cannot
  be suspended at once; their orders must first be completed or cancelled.

### Marketplace content moderation (UC18)

- The Admin workspace has separate Items, Categories and Reviews screens with search/filter
  controls and themed confirmation dialogs. Students receive 403 for every UC18 route.
- The item directory paginates at 10 rows and retains search/category/status filters.
- Removing an item is a reversible moderation tombstone: `moderation_status=removed`. The row,
  uploaded image and existing orders remain for history, but Browse, direct item detail, new
  orders and urgent-request category matching all exclude it.
- **Removal waits for open orders (10 December 2026).** An item with any `pending`, `accepted`,
  `in_progress` or `delivered` order cannot be removed (`Item::removalBlockReason()`, asked by
  the controller under the item row lock and again by `removeByAdmin()`). Before this rule the
  seller could still accept and fulfil a pending order on a removed item. The item lock is
  the same one checkout takes, so no order slips in between. The page shows the "on hold" tag in
  place of the Remove button. Restore is not restricted. Review removal needs no such rule: a
  review exists only on a `completed` order.
- Seller availability and admin moderation are separate facts. Restoring an item never changes
  `availabilityStatus`; an item paused by its seller stays paused. A seller cannot edit,
  republish or delete an item while an administrator has removed it. Seller-deleted
  (soft-deleted) items no longer appear in the admin item directory; an admin order detail
  shows their title with “(deleted by seller)” instead of a link.
- Removing a review is also a reversible tombstone. Student order pages hide its stars and text,
  seller rating/count calculations exclude it, and the original row remains linked to the order.
  This preserves UNIQUE(`orderID`), so moderation cannot be exploited to submit a replacement.
- Admins can create and edit categories. The slug is generated on creation and deliberately stays
  stable after a rename so old URLs do not break. Only the approved local icon keys are accepted.
- A category can be deleted only when it has no items and no urgent requests. The controller checks
  both relationships and the database RESTRICT foreign keys remain the final race-condition guard.
- Item/review status transitions lock and reload the row. Repeating a stale Remove or Restore
  action is refused without overwriting the current state.

### Transaction monitoring (UC19)

- The Admin dashboard at `/admin` (redesigned 15 December 2026 at the user's request) shows four
  tiles: **Total users** (students · admins), **Total products and services** (not deleted;
  how many are available now), **Total orders** (how many are still open) and **Total
  transactions** = completed orders, with their value from `orderQuantity × agreedPrice`.
  Then a podium of the **top 3 sellers** by average visible rating (ties: more reviews, then
  name), the **top 3 products and services** by completed purchases with their seller (urgent
  request orders have no item and are not counted), three plain-CSS charts (orders per day for
  the last 14 days, an orders-by-status donut drawn with `conic-gradient`, items per category in
  the category colours), and the recent order and urgent request lists. Every figure is read
  live; nothing is cached. No chart library: bar heights and the gradient come from the
  controller as inline styles.
- The transaction value is an oversight metric, not platform revenue, because SoSmart never
  processes or holds the students' money.
- The receipt link on an admin order page ("Open private receipt") is bold and underlined.
- Orders and payments can be searched by order ID or participant identity and filtered by order
  status, payment status and item/urgent request source. Admin can inspect the source, participants,
  timeline, review and privately stored receipt, but cannot change transaction state.
- Urgent request monitoring shows the same one status the buyer sees (Active, Accepted, Cancelled or
  Expired), so a request past `urgentReqExpiresAt` is reported as Expired straight away.
- Admin sees each request's buyer price and, once accepted, the accepting seller and linked order.
  There is no Admin close/accept action; buyer and seller lifecycle authority remains unchanged.
- Every UC19 route remains behind authenticated, active-account and Admin middleware. Numeric IDs,
  malformed filters and empty result states are covered by feature tests.

### Manage Product and Service (seller items)

- Full CRUD for the seller's own items: Create (New item), View (Selling list), Edit, and
  Delete. Pause/Resume is part of Edit: the Availability panel on the edit page posts to
  `selling.toggle`; the Selling list shows only Edit and Delete.
- Delete is a soft delete (`itemDeletedAt`) confirmed in the themed danger dialog. It works even
  when orders exist, keeps the photo for order history, and cannot be undone by the seller. A
  deleted item returns 404 for edit/toggle/delete/detail and no longer matches urgent
  requests; a Place order posted from a form opened before the Delete is refused with the
  "withdrawn" message instead (the order route binds `withTrashed()`; no order is created). An admin-removed item still cannot be deleted by the seller.
- All writes load through `$seller->items()`, so another seller's item returns 404.

### Normal order lifecycle

```text
pending ──seller accepts──> accepted
accepted ──buyer uploads receipt; seller verifies──> in_progress
in_progress ──seller marks delivered──> delivered
delivered ──buyer confirms received──> completed

pending/accepted ──buyer cancels before uploading a receipt, or after it is rejected──> cancelled
pending ──seller declines──> cancelled
```

- `agreedPrice` and seller are snapshotted from the item, never accepted from request input.
- Whether an item can be ordered is one rule, `Item::orderRefusalFor($buyerId)`: own item,
  withdrawn (paused, seller-deleted or admin-removed) or seller account not verified. The item
  page asks it to choose the form or a notice; `Order::fromItem()` asks it again on the locked
  row and throws `ItemNotOrderable` with the reason. An item paused, deleted or removed between
  page load and Place order is therefore refused with a message, never a 404 and never an order.
  The controller only shows the message. Since 10 December 2026 both parties' account rows are
  share-locked first (`Order::lockParties()`), because suspension now depends on a count of open
  orders; a buyer suspended mid-checkout gets `REFUSED_BUYER_INACTIVE`.
- An item may instead contain 2–10 seller-defined named choices. Its `price` is atomically kept
  at the cheapest choice for “From” displays. The buyer must select an option; checkout resolves
  the current option through that item and snapshots both its name and price on the order.
  Later seller edits therefore cannot rewrite historical order wording or value. Single-price
  items and older open forms continue through the original path unchanged.
- Payment must be verified before `in_progress`; there is no separate Start button.
- **No cancelling once a receipt is uploaded (25 December 2026, the user's decision).** The buyer can
  cancel until they upload a receipt, and again if the seller rejects it; a waiting or verified
  receipt refuses it (`Order::canBeCancelled()`, checked again on the locked row). SoSmart cannot
  return money, so an order the buyer says they paid for must be checked first. Trade-off: if the
  seller is slow to check, the buyer waits and messages them. Viva line: once a buyer says they have
  paid, the order cannot be cancelled until the seller checks the receipt.
- After acceptance, seller cancellation is deliberately not supported; exceptional cases are
  handled personally outside the system to keep the normal flow simple.
- Seller marks Delivered; buyer marks Received, and that is the only way an order completes. The
  planned 60-minute automatic completion was dropped on 23 December 2026 (the user's decision after
  the lecturer asked where the hour came from): its constant, scope and seller message are gone.
  Viva line: only the buyer knows whether the order arrived, so only the buyer closes it.
- UC10 permits the owning buyer to leave one final 1–5 star review only after completion. Written
  text is optional and limited to 1,000 characters. The buyer order page owns the form; both buyer
  and seller order details show the submitted read-only review.
- Review creation locks and reloads the order, so a stale/double submission cannot replace the
  first review. The database UNIQUE(`orderID`) and rating CHECK remain the final integrity layer.
- Admin-removed reviews remain the order's final review but are hidden from students and excluded
  from the seller's derived rating until restored.
- Item detail shows the latest three visible reviews earned by that seller across completed
  orders. Reviewer text is escaped, and the aggregate count/rating uses the same visible relation.

### Payment review (UC13)

- The seller checks the uploaded receipt against their own banking account.
- Verify Payment atomically marks the payment verified and moves the order to `in_progress`.
- Reject Receipt leaves the order `accepted` and allows the buyer to upload a replacement.
- Both actions use the shared themed dialog component. Verification uses the forest treatment;
  rejection uses a restrained danger treatment. Neither uses the browser's default popup.
- A screenshot is evidence for review, not proof that money settled; the seller's bank remains
  the source of truth.

### Order step (whose move it is)

`Order::step()` is the one place that combines `orders.status` and `payments.status` into one of
eight moments, the `App\Enums\OrderStep` enum: `Placed`, `AwaitingPayment`, `ReceiptToCheck`,
`ReceiptRejected`, `InProgress`, `Delivered`, `Completed`, `Cancelled`. Each step knows whose move
it is (seller: Placed, ReceiptToCheck, InProgress; buyer: AwaitingPayment, ReceiptRejected,
Delivered; nobody: Completed, Cancelled) and its light on the five-bulb string (1–5, none when
cancelled). `needsBuyerAction()` / `needsSellerAction()` ask the step.

Every order screen reads from it: the big word and "Step n of 5" (`partials/order-head`), the
list-row line (`partials/order-turn`), the lights (`partials/order-lights`, which keeps only bulb
labels and times), the next-step panels and the action buttons on both order pages. The words
per step and viewer live in `lang/en/order-steps.php` (word, row, panel; `''` row prints
nothing); `Order::stepWords($viewer)` fills in names and the total, and views add "Your move"
when it is the viewer's step. Adding a moment means editing the enum, `step()` and that file.
Cancel keeps `canBeCancelled()`; the stored status badge and the seller's meeting-point panel
still read `status` (they describe stored status, not whose move). `PaymentController`'s payable
check is unchanged.

### Selling action badge

The gold Selling count (`scopeNeedsSellerAction`, SQL so it does not load every order; a test
checks it agrees with `step()` for all eight moments) includes each order once when it is:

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

Buyer order-list rows show the item photo on the left. A photo-less item or a
urgent-request-derived order uses its category icon in the same thumbnail space, so every filter has
a consistent visual anchor.

### Notifications (inbox removed 27 October 2026)

- There is no in-app notification inbox, bell link or unread badge; `/notifications` returns 404.
  `NotificationController`, the three `App\Notifications` classes, the Notifiable trait on `User`
  and the `notifications` table were removed. No notification records are stored.
- Each party learns about an event where they already work: matching sellers see a new request in
  **Available work** (and its navigation count), buyers see who accepted on their **request page**,
  and the accepting seller lands on the generated order (also in **Incoming orders**).
- There is no notification setting. Web Push for new matching urgent requests was removed on
  15 December 2026 (top of file).
- **Telegram (19 December 2026):** every student links the SoSmart bot before using the
  marketplace (top of file). Eleven order and request events send a Telegram alert (top of file,
  "Telegram alerts").

### Urgent Request design

Changed on 12 November 2026 (developer's decision, to be reported to the supervisor): the
sealed-offer round was removed. The flow is now **buyer posts a request with a price → first
matching seller accepts that price → order created**. Sellers no longer send prices, and the
buyer no longer compares and chooses offers.

- Buyer must choose a category **and a price** (`compensation`, chips RM3/5/10/Other). The
  description is optional. Sellers accept the price as it is; there is no counter-offer.
- Every urgent request expires after five minutes at database level.
- UC12/UC13 provide the buyer's own Active/Accepted/Cancelled/Expired list, creation form, detail
  page and live countdown. The browser never supplies
  owner, status or expiry.
- **One status, four words (25 December 2026).** Every screen, filter, count and test uses
  `App\Enums\UrgentRequestStatus`: **Active, Accepted, Cancelled, Expired** (meanings in
  `GLOSSARY.md`). The database stores active or accepted; `UrgentRequest::effectiveStatus()` adds
  the deadline and the linked order for one request, and `UrgentRequest::withStatus()` applies the
  same rule in SQL. `UrgentRequestStatusTest` checks that both agree. "Live", "Closed" and the
  separate "Stored status" row are gone; filter links use `accepted`, and an old `closed` link opens
  the default tab. Viva line: the status rule lives in one place, so the buyer, the seller and the
  administrator can never see different words for the same request.
- A request past `urgentReqExpiresAt` is Expired at once, because every query checks the deadline. No
  scheduled job is needed; the planned one was dropped on 25 December 2026 (the user's decision). The
  stored value `expired` stays in the enum but nothing writes it.
- Targets are verified sellers who:
  - enabled `sellers.isAvailable`;
  - are not the buyer; and
  - have an available item in that category (`Item::available()`: not paused, not
    admin-removed, not deleted, seller verified).
- The buyer who posted it must still be verified (10 December 2026). A buyer suspended while
  their request is Active could never pay, so the request leaves every feed, targeting and accept
  path, and `acceptBy()` refuses with “This request is no longer available.” (checked on the
  share-locked account row).
- This matching rule lives in one section of `UrgentRequest` with three ways in, all built from
  `Seller::available()` and `Item::available()`: `matchingSeller($seller)` (requests for a
  seller: Available work and the navigation count), `targetSellers()` (sellers for a request: the
  posted "matched N sellers" message) and `matchesSeller($id)` (one seller, one request:
  `acceptBy()` under the lock). A feature test checks that
  all three agree for eligible, opted-out, no-item, other-category, paused, removed, deleted,
  suspended and own cases.
- `sellers.isAvailable` controls urgent requests only. It never hides ordinary items.
- Posting lists the request in every matching seller's Available work feed. There is no phone
  alert (Web Push removed 15 December 2026).
- A seller cannot accept their own urgent request.
- UC19 is the seller-only Available work feed: each Active matching request shows “Buyer pays
  RMx” and one **Accept** button, which opens a confirm dialog (“Accept for RMx?”). The POST
  `/urgent-requests/{id}/accept` returns 404 only for the seller's own request or an unknown id.
  Eligibility is enforced by `acceptBy()` under the lock, so guessing a URL cannot bypass it; a
  seller who stopped matching (urgent requests turned off, last item in the category paused)
  after the feed loaded gets a message instead of a 404 (user's decision, 1 December 2026; it
  reveals only that a request id exists).
- UC20 Accept Request (`UrgentRequest::acceptBy()`) locks the urgent request row, then refuses a request
  that is already accepted (“Another seller has already accepted this request.”), expired (“This
  request has expired.”), the seller's own, or without a price, and finally a seller who no longer
  matches (“You can no longer accept this request. You need urgent requests turned on and an
  available item in this category.”). Otherwise it marks the urgent request
  accepted and creates one order at `accepted` with `agreedPrice` = the buyer's price and quantity `1`.
  First seller wins: a second seller who taps at the same moment waits on the lock and then gets
  the “already accepted” message. UNIQUE(`orders.urgentReqID`) is the database backstop.
- The order starts at `accepted` because both sides already agreed (buyer named the price,
  seller accepted it); the next step is the buyer paying. Seller, price, source, status and
  quantity never come from form input.
- The accepting seller is redirected to the new order; the buyer's request page shows
  “{Seller} accepted · Order #n for RMx” with a View order button.
- The Urgent request navigation count is the number of Active matching requests (accepted ones
  drop out).
- When that order is cancelled, the buyer's request list and page and Admin monitoring show the
  request as **Cancelled** (own filter tab, not counted as Accepted). The stored status stays
  `accepted`; `UrgentRequest::effectiveStatus()` and the `withStatus()` scope read
  `orders.orderStatus`, so nothing is stored twice (25 December 2026).
- An unaccepted request simply expires; the buyer can post again.

---

## 7. Security and integrity patterns

Apply these consistently in new controllers:

- **Load through the owner's relation:** `$buyer->orders()->findOrFail($id)` and
  `$seller->items()->findOrFail($id)`. A different user's row returns 404, avoiding row-existence
  disclosure.
- **Never trust request ownership, prices, or statuses.** Read owner and price from authenticated
  relations/source records; status changes go through model behaviour.
- **Check twice:** hide invalid controls in the view and enforce the same rule server-side because
  another request may change state while the page is open.
- **Lock and reload mutable state:** stale cancel, decline, upload, verify, and reject requests must
  not overwrite newer state.
- **Uploads:** validate actual image content and size; let Laravel generate names; keep the old file
  until the new database path saves; delete the new file if saving fails.
- **Storage:** item photos and DuitNow QR images use `public`; bank receipts use `local`
  (`storage/app/private`) and are streamed only after buyer/seller/admin authorization.
- **Inactive sellers:** only verified seller accounts appear/order normally. Urgent request opt-out is a
  different flag and must not affect normal trade.
- **Route identifiers:** constrain numeric IDs so malformed strings return 404 rather than reaching
  typed controller arguments.
- **Search/filter input:** handle array-shaped or unknown input safely rather than throwing 500.
- **JavaScript text:** do not interpolate user-controlled item titles into confirmation scripts.
- **CSRF/session:** all state-changing forms use POST + CSRF; login regenerates session IDs.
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
| Shared primary-key names | `studentID`, `buyerID`, `sellerID`, and `adminID` are clear PK/FK labels while retaining the inherited parent ID value; Eloquent uses explicit keys. |
| QR creates Seller | A seller needs a payment destination before publishing; uploading the QR creates the seller subtype. “Become seller” is not a user goal/use case. |
| One items table for products/services | Both use the same browse, order, payment, and review flow; `categories.type` records the real-world difference. |
| No inventory table | Sellers manually pause each item, supporting one-off goods and repeatable services without false stock assumptions. |
| Item options plus order snapshot | Options belong to one item and hold seller-controlled prices; the order stores the selected label and agreed price so later edits cannot rewrite a completed agreement. |
| No cart | Direct QR payment is per seller and cannot be consolidated; a cart adds complexity without its main benefit. |
| No payment amount field | The expected amount is already `quantity × agreedPrice`; buyer-entered amounts create typo/fraud disagreement. |
| Payment verification starts work | Seller verification is the moment the system knows the seller is willing to act on received funds; a second Start button would be forgotten. |
| Manual receipt confirmation | Seller marks Delivered; buyer confirms Received. The planned 60-minute fallback prevents indefinite stalling but requires a real scheduler before it is promised in UI. |
| Urgent request category via items | A seller's offered categories already exist through items, so another seller-category join table would duplicate data. |
| No phone push | Web Push was removed on 15 December 2026: background delivery on Android was never reliable, and the Available work feed with its navigation count was always the guaranteed way a seller finds new requests. |
| Telegram bot, required | Supervisor review (19 Dec 2026): students forget orders without a reminder and phones silence email. Telegram bots are free and students already live in Telegram; WhatsApp's official API needs Meta business verification and per-message fees. Linking is required so every student can be reached. `getUpdates` polling instead of a webhook needs no public URL. |
| Buy / Sell / Both, switchable | Lecturer's question (19 Dec 2026): a student who only wants to sell should not have to be a buyer. Roles are chosen at registration and switched on the profile; a flag, not a delete, because orders and reviews point at the role rows. |
| No in-app notification inbox | Every event already appears on the page where the user acts on it (Available work, request page, Incoming orders), so a separate inbox duplicated information and added a use case without a new user goal. |
| Seller soft delete | Stamping `itemDeletedAt` lets a seller permanently withdraw any item while every order keeps an intact record of what was bought; a hard delete was impossible once an item had sold. |
| Fixed buyer price, first seller accepts | In a five-minute urgent request the buyer wants help fast, not a comparison task; one price that sellers accept as it is gives both sides one decision each, and removed a whole table (`broadcast_responses`) and a use case. |
| Row lock plus UNIQUE for first-wins | Locking the urgent request row makes simultaneous accepts queue so only the first succeeds; UNIQUE(`orders.urgentReqID`) guarantees one order even if a future code path forgets the lock. |
| Final one-per-order reviews | A completed transaction earns one buyer review. No edit/delete flow prevents repeated rating manipulation, while ownership is derived through the order. |
| Custom Blade admin area | Three defined admin use cases do not justify adding Filament's separate Tailwind/build stack; ordinary Laravel middleware, controllers and Blade remain readable and use the same tested domain models. |
| Student-only UC17 status actions | Administrators inspect all accounts but only Student status is managed; protecting Admin accounts prevents accidental lockout and matches “Manage User Accounts” as the student-trust use case. |
| Separate item availability/moderation | `availabilityStatus` expresses the seller's choice; `moderation_status` expresses the admin's decision. Combining them would let a seller undo moderation by pressing Resume. |
| Review moderation tombstone | Hiding instead of deleting preserves the order audit trail and one-review UNIQUE key, while visible rating queries omit abusive content. |
| Stable category slug on rename | The name may improve without invalidating old category links; slug collisions are handled when the category is first created. |
| Read-only Admin transaction monitoring | UC19 supports oversight and dispute evidence without giving an administrator a hidden way to rewrite buyer/seller decisions or financial state. |
| Transaction value is not revenue | The dashboard totals completed orders for monitoring only; payment occurs directly between students and no money belongs to the platform. |
| CSS-only dashboard charts | Bars, meters and a `conic-gradient` donut need no chart library or JavaScript, keep the no-build rule, and still render if the network drops during a demo. |

---

## 9. Use cases and implementation status

On 8 December 2026 the inventory was split so that each use case holds one activity (SRS review
checklist, MyDEBT/CometCrew format). On 23 December 2026 UC34 and UC35 were added at the end, without
renumbering. It is now **35 numbered use cases, UC01–UC35**, where the two
Manage use cases are groups split into a/b/c/d leaves (UC18a–d, UC29a–d), giving 41 leaf use cases.
New: UC02 Verify Account («include» of UC01), UC05 Change Password, UC06 Upload DuitNow QR and UC07
Update Urgent Request Availability (each «extend» UC03 View Profile). Renamed: Accept Incoming Order →
**Verify Incoming Order** (accept or decline), Moderate Product and Service → **Update Product and
Service Status**, Moderate Review → **Update Review Status**. Admin joins UC09 View Product and
Service. Either/or actions stay one use case named Verify…/Update … Status. Pause/resume is part of
UC18c Edit. Code comments, route comments, CSS and test headers, the SRS, the SDD and the drawio
diagrams use these numbers; earlier §12 entries keep the numbers of their time (the 12 November
UC01–UC29 numbering and the 27 October 30-use-case numbering are historical).

Supervisor rule: a “Manage …” use case must cover full CRUD; otherwise the operations are separate
use cases. Log In is not a use case; being logged in is a precondition. `routes/web.php` labels
every route group with its use case(s), so it doubles as the traceability index from diagram to code.

| UC | Use case | Actor(s) | Main implementation |
|---|---|---|---|
| UC01 | Register Account «include» UC02 (matric only; Buy / Sell / Both) | Buyer, Seller | `AuthRegisterController`, `EmailOtp` |
| UC02 | Verify Account | Buyer, Seller | `AuthVerifyOtpController` |
| UC03 | View Profile | Buyer, Seller | `ProfileController@edit` |
| UC04 | Edit Profile «extend» UC03 | Buyer, Seller | `ProfileController@updateDetails` |
| UC05 | Change Password «extend» UC03 | Buyer, Seller | `ProfileController@updatePassword` |
| UC06 | Upload DuitNow QR «extend» UC03 (becomes Seller) | Buyer, Seller | `ProfileController@updateQr` |
| UC07 | Update Urgent Request Availability «extend» UC03 | Seller | `ProfileController@updateAvailability` |
| UC08 | View Receipt | Buyer, Seller, Admin | `PaymentController@receipt` |
| UC09 | View Product and Service | Buyer, Admin | `ItemController@index/show`, `AdminItemModerationController@index/show` |
| UC10 | Place Order | Buyer | `OrderController@store` |
| UC11 | View Order | Buyer | `OrderController@index/show` |
| UC12 | Cancel Order | Buyer | `OrderController@cancel` |
| UC13 | Make Payment | Buyer | `PaymentController@create/store` |
| UC14 | Mark as Received | Buyer | `OrderController@confirmReceipt` |
| UC15 | Leave Review | Buyer | `ReviewController`, `Order::leaveReview()` |
| UC16 | Create Urgent Request | Buyer | `UrgentRequestController@create/store` |
| UC17 | View Urgent Request | Buyer | `UrgentRequestController@index/show` |
| UC18a–d | Manage Product and Service: Add / View / Edit (incl. pause, resume) / Delete (soft) | Seller | `SellerItemController` |
| UC19 | View Incoming Order | Seller | `SellerOrderController@index/show` |
| UC20 | Verify Incoming Order (accept or decline) | Seller | `SellerOrderController@accept/decline` |
| UC21 | Verify Payment (verify or reject receipt) | Seller | `SellerPaymentController` |
| UC22 | Mark as Delivered | Seller | `SellerOrderController@markDelivered` |
| UC23 | View Available Request | Seller | `AvailableUrgentRequestController@index` |
| UC24 | Accept Request | Seller | `AvailableUrgentRequestController@accept`, `UrgentRequest::acceptBy()` |
| UC25 | View Dashboard | Admin | `AdminDashboardController` |
| UC26 | View Users | Admin | `AdminUserController@index/show` |
| UC27 | Update Account Status (verify, suspend, reactivate) | Admin | `AdminUserController@verify/suspend/reactivate` |
| UC28 | Update Product and Service Status (remove, restore) | Admin | `AdminItemModerationController@remove/restore` |
| UC29a–d | Manage Category: Add / View / Edit / Delete | Admin | `AdminCategoryController` |
| UC30 | View Reviews | Admin | `AdminReviewModerationController@index` |
| UC31 | Update Review Status (remove, restore) | Admin | `AdminReviewModerationController@remove/restore` |
| UC32 | View Order and Payment | Admin | `AdminTransactionController` |
| UC33 | View Urgent Request Details | Admin | `AdminUrgentRequestMonitorController` |
| UC34 | Connect Telegram | Buyer, Seller | `TelegramLinkController@show/check` |
| UC35 | Update Buying and Selling Role «extend» UC03 | Buyer, Seller | `ProfileController@toggleBuying/toggleSelling` |

Phone notifications (Web Push) were removed from the system on 15 December 2026. Telegram
notifications are not a use case: no actor starts them. They are a system step in the nine use cases
that cause them (UC10, UC12, UC13, UC14, UC16, UC20, UC21, UC22, UC24; eleven alerts), like the OTP
email in UC01. The 19 December 2026 changes are in every diagram page (draw.io) and in the SRS and
SDD documents since 24 December 2026.

On 25 December 2026 the SRS and SDD were formatted to be bound with the report as appendices: A4,
the report's margins (3 / 2 / 4 / 2.5 cm), Times New Roman and bold headings. SDD section 2.4 is now
the Detailed Design Class Diagram, section 7 uses the reference project's matrix format, and each
use case in the SDD appendix shows its actor and use case, First Cut DDCD and MLSD in that order.
Since 26 December 2026 the DDCD and First Cut DDCDs leave out the service classes (EmailOtp,
TelegramAlerts, Telegram); the MLSDs, the package diagram and the matrix still show them.

`include` means always; `extend` means optional/conditional.

### Next build order

1. Finish the report: the abstract and the last Gantt weeks. The diagrams, SRS, SDD and report
   Chapters 4 and 5 follow the final system since 24 December 2026.
2. Continue visual alignment through the remaining use cases; when a prototype sketch is absent,
   extend its established theme without inventing new system behaviour.

Do not mistake an existing model method for a completed use case. A use case is complete only
when its controller, authorization, routes, views, invalid paths, and tests exist.

---

## 10. Important model API

| Call | Contract |
|---|---|
| `Student::asBuyer()` | `firstOrCreate` buyer; call only from writes because GET must not create rows |
| `Student::asSeller()` | creates seller subtype when a valid QR is uploaded |
| `Order::fromItem(...)` | locks the item (including soft-deleted rows), refuses through `orderRefusalFor()` on the locked row with `ItemNotOrderable`, validates any option through it, and snapshots seller, selected option and price; request cannot choose a price |
| `Item::orderRefusalFor(?int $buyerId)` | null, or `REFUSED_OWN` / `REFUSED_WITHDRAWN` / `REFUSED_SELLER_UNAVAILABLE`; the one ordering rule shared by the item page and checkout. `isOrderable()` is `orderRefusalFor(null) === null` |
| `ItemNotOrderable` (`app/Exceptions`) | carries `reason` and the buyer-facing message; separate from the plain `RuntimeException` used for an invalid option |
| `Order::fromUrgentRequest(UrgentRequest, Seller)` | creates urgent-request-derived order at accepted, quantity 1, price = buyer's `compensation`; call through `UrgentRequest::acceptBy()` |
| `Order::transitionTo(...)` | locks/reloads and is the only lifecycle gate |
| `Order::canBeCancelled()` | pending or accepted, with no receipt or a rejected one; `transitionTo('cancelled')` asks it again on the locked row |
| `Order::decline()` | seller decline only from current pending state |
| `Order::step()` → `OrderStep` | the one combination of order and payment status into eight moments; `whoseMove()`, `light()`, `lightLabel()` |
| `$order->stepWords($viewer)` | word, row (null = nothing), panel and `yours` for 'buyer'/'seller', from `lang/en/order-steps.php` |
| `$order->needsSellerAction()` / query scope | `step()->whoseMove() === 'seller'`; the SQL scope serves the badge, tabs and filter and is tested against `step()` |
| `$order->needsBuyerAction()` | `step()->whoseMove() === 'buyer'` (pay, re-upload, confirm receipt); row marker and next-step panel only |
| `Order::total()` | exact `bcmul`, never float money arithmetic |
| `Order::leaveReview()` | locks completed order and creates its one final buyer review |
| `Payment::verify($receiptVersion)` | accepted+pending only; atomic verify/start-work |
| `Payment::reject($receiptVersion)` | accepted+pending only; leaves order accepted |
| `Payment::receiptVersion()` | receipt-path fingerprint that rejects stale review forms |
| `Payment::replaceReceipt()` | allowed only after rejection |
| `Seller::averageRating()` | derived; lists should use `withAvg`/`withCount` to avoid N+1 |
| `Item::removeByAdmin()` / `restoreByAdmin()` | changes guarded visibility without deleting history or seller availability |
| `Review::removeByAdmin()` / `restoreByAdmin()` | hides/restores feedback while retaining the one-review audit row |
| `UrgentRequest::raise(Buyer, categoryId, price, ?description)` | creates and refreshes so database defaults are available; price is required |
| `UrgentRequest::acceptBy(Seller)` | locks the request; refuses accepted/expired/own/unpriced/no-longer-matching; marks it accepted and creates one order atomically (first seller wins) |
| `UrgentRequest::effectiveStatus()` → `UrgentRequestStatus` | the one status of a request, from the stored value, the deadline and the linked order |
| `UrgentRequest::withStatus(UrgentRequestStatus)` scope / `statusCounts($requests)` | the same rule in SQL, for lists and tab counts |
| `UrgentRequest::isActive()` / `markAccepted()` | shorthand for Active / stores `accepted` (used by `acceptBy()`) |
| `UrgentRequest::matchingSeller(Seller)` scope | requests this seller matches (not expiry-filtered; add `withStatus(UrgentRequestStatus::Active)`); Available work and the navigation count |
| `UrgentRequest::targetSellers()` | verified, opted-in, matching-item sellers except buyer; the posted "matched N sellers" count |
| `UrgentRequest::matchesSeller(int)` | fresh yes/no for one seller; `acceptBy()` re-check |
| `Item::delete()` (SoftDeletes) | seller soft delete; stamps `itemDeletedAt`; `Item::withTrashed()` reads deleted rows |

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
| Seller-name search was missing | item search includes `seller.user.name` while preserving category/availability |
| Urgent request opt-out incorrectly implied seller unavailable for ordinary sales | `isAvailable` now remains urgent-request-only |
| Payment and order could disagree after partial verification | one transaction; both change or both roll back |
| Stale cancel/decline/review could overwrite newer state | lock and re-read current order; verify required prior state |
| Old browser tab could review a replacement receipt | receipt fingerprint required by seller review action |
| Upload failure could delete old QR/photo/receipt | save new path first; preserve old file; clean failed new file |
| Suspended seller remained orderable | browse/detail/store all require verified seller account |
| Malformed filters or non-numeric IDs caused server errors | input shape checks and numeric route constraints |
| Item title could break JavaScript confirmation | fixed confirmation text instead of interpolation |
| Concurrent item deletion could hit an unhandled FK error | catch restriction and suggest pausing the item |
| Seller lacked meeting-point information | show buyer's current saved delivery details after acceptance |
| Status labels made unsupported claims | neutral cancellation text; Accepted/Open labels; no promised scheduler |
| Selling action count differed between surfaces | one request-scoped shared query/composer |
| Buyer Home did not match the approved prototype | implemented Buyer 04 category rail and service feed |
| Empty marketplace said “items in right now” | category wording is now conditional and tested |
| Verified admins logged into the student marketplace with no usable destination | role-based login now opens the protected administration workspace |
| Seller could undo an admin item removal with Resume | independent moderation state blocks every seller mutation and all public/order/urgent request entry points |
| Deleting an abusive review would allow a replacement review | review is tombstoned, hidden and excluded from rating while UNIQUE(`orderID`) remains occupied |
| Category rename could break bookmarked links | update changes display fields but preserves the original generated slug |
| Administrator had no cross-system operational overview | UC19 dashboard and read-only order/payment/urgent request monitoring now expose accurate KPIs and evidence without adding mutation authority |
| An urgent request still said Accepted after its order was cancelled | Cancelled is derived from the linked order in `UrgentRequest::effectiveStatus()`; buyer and Admin lists have a Cancelled tab (25 December 2026) |
| The same urgent request was Active/Accepted to the buyer but Live/Closed to the administrator | `UrgentRequestStatus` enum used by every screen; stored `closed` renamed to `accepted` (25 December 2026) |
| A stale `active` urgent request looked live to an administrator | monitoring uses the semantic expiry time as well as the stored status |
| Numeric order/urgent request search could call an unavailable query helper | explicit primary-key comparison is used and regression-tested |
| Item detail omitted the reputation evidence shown in the prototype | only this item's reviews (15 Dec 2026), loaded with buyer identity; removed reviews stay hidden and no rating is stored redundantly |
| Desktop pages left excessive unused space beside the content | signed-in Buyer/Seller shells use 1200px, signed-in form shells use 900px, and Admin content fills the Grid column beside its flush-left sidebar |
| Admin user/item tables showed too many rows at once | both directories now paginate at exactly 10 rows and retain active filters |
| One item could not represent several seller-priced choices | normalized item options drive a required buyer choice; the order snapshots its chosen label and database price |
| Old item forms failed after adding pricing modes | a missing mode is treated as the original single-price form, preserving safe stale-tab submissions |
| UC19 order detail regression expected a missing boundary notice | the read-only administrator notice is restored and the full suite is green |
| An item that had sold could never be deleted (RESTRICT) | seller Delete is a soft delete; orders and categories still reach the row via `withTrashed()` |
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
| Buyer cancels while the receipt waits (button hidden; old open page posts anyway) | refused with “This order can no longer be cancelled. Message the seller instead.”; order remains accepted |
| Buyer cancels after the seller rejects the receipt | order cancelled |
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

15 December, phone notifications removed, demo reset, Reactivate, dashboard, wider Home, larger
text (top of file, §3, §4, §6 UC17/UC19, §13): the full MySQL suite passed **347 tests, 1,984
assertions** in 46.9 seconds; `route:list --except-vendor` lists **67** routes. The drop is
from deleting the four push test files (`PushSubscriptionTest`, `PushSubscriptionStorageTest`,
`UrgentRequestPushTest`, `WebPushSenderTest`) and the Node `push-settings` browser test.
`ManageProfileTest` now checks a seller sees no phone-notification setting and
`/notifications/push/subscribe` is 404. New `ResetDemoCommandTest` (3 tests): the seeded catalogue
has 13 items (18 after the Melaka catalogue the same day, 17 available), 14 completed orders, 12 reviews, photos only on Farah's five items, nobody buys their
own item; a reset wipes an extra order and keeps every user; declining the prompt changes
nothing. `ManageUserAccountsTest` uses the `reactivate` route. The dashboard test
(`MonitorTransactionsTest`) adds a completed, reviewed order of 2 × RM2.50 and checks the four
tiles ("2 still in progress", "Completed orders worth RM5.00"), the top-seller score
"4.0 (1 review)", "Sold by Aina Sofea", the chart headings and "1 live". The migration dropping
`push_subscriptions` ran on `sosmart`, and `sosmart:reset-demo` ran there after the backup (13
items, 14 completed orders). Checked in Chrome at 1920px: Buyer Home shows five cards a row
beside the white category rail, with price and full seller name on separate lines; the Admin
dashboard shows the tiles, podium (Danish 4.8, Farah 4.8, Mei Ling 4.3), top items (B&W
printing 4, Farah's nasi lemak 3, Nasi Lemak Breakfast Run 2), the 14-day bars, the donut and
the category bars; the admin order page shows "Open private receipt" bold and underlined.
Melaka catalogue and 20-item page (same day, §4, §13): after a second backup
(`sosmart-before-melaka-reset-2026-12-15.sql`) and a reset, the full MySQL suite passed **347
tests, 1,986 assertions**; `ResetDemoCommandTest` checks 18 items with 17 available, and the
browse paging test now uses 21 items against the page size of 20. In Chrome at 1920px Home shows
17 cards, "17 items", and no page links.
Farah's QR and the payment-page QR size (same day, §4, §13): Farah's QR, a blurry 435x704
photo of a printed sign, was replaced by a drawn 1200x1380 SAMPLE card (rounded modules, "FN"
badge, error correction H; the code holds a demo message, not a payment code) at
`qr/farah-duitnow.png`, and `DevelopmentSeeder` copies it from `demo-images/` for her. The
earlier upload stays on disk. `payments.css` now shows the QR at up to 340px wide (height
follows, capped at 440px), up from a 220px square. In Chrome (logged in as Farah) the
profile trader card shows the new card after a hard refresh: the browser had cached an older
placeholder with the same file name. The buyer payment page was not opened in Chrome because
that needs the buyer's login. The full MySQL suite then ran 348 tests: 347 passed, and
`FormErrorDisplayTest::test_a_failed_urgent_request_lists_each_problem_and_marks_the_category_cards`
failed because it still expects "Sellers see this price and accept it as it is.", which the
user's own edit to `urgent-requests/create.blade.php` (22:24) removed; that file was not
touched here.
Item-page reviews (same day, §4): `PlaceOrderTest` checks that a seller's nasi lemak review never
appears on their airport run page, which shows "Reviews of this item (0)" and "No reviews yet",
while the nasi lemak page shows it under "Reviews of this item (1)". The full MySQL suite passed
**348 tests, 1,994 assertions**. In Chrome, the seeded Weekend Airport Run shows only "Reviews of
this item (0)" and the empty state.

14 December, ERD naming rename (top of file, §5): migration
`2026_12_14_000001_rename_schema_to_erd_names` was run up, down and up again on `sosmart_testing`,
then on `sosmart` after a `mysqldump` backup; the development data kept 12 items, 44 orders and 9
users. The public upload folder `storage/app/public/listings` was renamed `items` (no item row had
a stored photo path). Every test was updated to the new field and column names; the full MySQL
suite passed 365 tests, 2,047 assertions (same counts as before), and `route:list
--except-vendor` still lists 70 routes. A diagnostic run with
`Model::preventAccessingMissingAttributes()` was used to catch leftover old names (it found the
missing Order/UrgentRequest primary keys and the `reviews_avg_reviewrating` alias); it is not left
on, because the existing code reads database defaults such as `role` from freshly created models.
A logged-in smoke check on `sosmart.test` (seeded student and admin) returned 200 for Browse,
an item page, My orders, My items, New item, Incoming orders, Urgent requests, Available work,
Profile and every admin page.

10 December, admin actions wait for open orders (§6 UC17/UC18, §16): new tests show that each of
`pending`, `accepted`, `in_progress` and `delivered` refuses Remove item with “This item has
1 open order. …” and Suspend for both the buyer and the seller with “This student has 1 open
order. …”, leaving `visible`/`verified`; the admin pages show the on-hold tag and no dialog;
direct `removeByAdmin()`/`suspendByAdmin()` calls throw; after the order is completed or cancelled
both actions succeed. A buyer suspended while their urgent request is live drops out of the
feed, targeting and `matchesSeller()`, and Accept returns “This request is no longer available.”
with no order created. `Order::fromItem()` refuses a buyer suspended mid-checkout with
`REFUSED_BUYER_INACTIVE`. The existing admin-profile test now expects the tag while the seller's
order is pending and the Suspend dialog after it is cancelled. Focused classes (ManageUserAccounts,
ModerateMarketplaceContent, AcceptUrgentRequest, PlaceOrder): 75 tests, 547 assertions passed.
Full MySQL suite: 365 tests, 2,047 assertions passed; 70 routes (no route added by this change;
the documented 69 had already drifted). The on-hold tag was not checked in a browser.

8 December, flythrough Stage 6 (models, materials, reduced motion, profiling; details in §4
"Landing flythrough"): `vite build` passes (main chunk 760 kB / 212 kB gzip, against 776 kB
before `ExtrudeGeometry` was replaced). Playwright (Chrome, debug slider, 1440×810) at story 0,
0.19, 0.25, 0.45, 0.5, 0.56, 0.6, 0.62, 0.66, 0.68, 0.7, 0.72, 0.77, 0.84, 0.9, 0.93 and 0.975,
compared with "before" shots of the blockout: kafe, library, hostel, bus shelter, trees, signs
and lamps in place; lamps glow at night; trail amber, not lemon. Fixed after the first pass:
lamp poles in the middle of the 0.70, 0.77 and 0.84 shots (moved to the far side of the road),
a lamp head over the order tracker, the library sign hidden under its eave (moved onto the
canopy), the sign letters stretched (now painted at the board's shape), the shelter's dark back
panel facing the camera at 0.25, and a lamp in front of the KAFE SISWA sign. The first warm-up
ran before the student markers had their per-instance colours and hid every marker; it now
runs after the first update, and Aina and the others show at 0.68–0.72 on 1440×810 and 390×844.
Ending unchanged: first covered frame 0.985 (1440×810) and 0.984 (390×844), as before.
Profiling, plain page, real wheel scroll through the film (WebGL draw calls counted by wrapping
the draw functions from outside the app): idle for 2 s, 0 of 242 frames drew; scrolling,
median frame 8.3 ms, 95th percentile 16.6 ms, at most 40 draw calls and 24,214 triangles in a
frame (median 22 and 18,236). Before the warm-up, frames of 42–83 ms came at scroll 718–956 px
(the campus first in view) on every run; after it, the worst frames were 25 and 33.5 ms, at no
fixed place. Reduced motion (Playwright `reducedMotion: 'reduce'`, 1440×810): no Lenis class,
stage pinned, eight stills each with its own line ("Scroll to explore" on the first, the hero
not inert on the last), the canvas at about 0.55 opacity 150 ms after each change (fading in),
and in the profile only 6 frames drew during the whole scroll. No page errors in any run.
`FlythroughDevPageTest` + `LandingPageTest` on MySQL: 6 tests, 65 assertions, passed (the full
suite was not rerun: no PHP changed).

1 December, flythrough Step 1 (blockout and camera path, dev page only): `npm run build` passes
(Vite 8.4, three 0.187; main chunk 562 kB / 141 kB gzip, almost all Three.js; debug chunk
26 kB, downloaded only with `?debug=1`). Browser check (Chrome, 1568×726) at progress 0, 0.25,
0.5, 0.6, 0.7, 0.84, 0.93 and 1: board close-up, campus reveal, overview, hostel/sky, cafeteria,
hostel approach, phone in view, phone screen filling the height; overview camera shows the whole
path; Next/Previous keyframe jump 0.25 → 0.33 and back to 0.12; "Copy this view" at 0.12 returned
exactly that keyframe's numbers; no console messages. `FlythroughDevPageTest` + `LandingPageTest`:
6 tests, 65 assertions passing. The full suite was not rerun: no flow changed.
Same day, path tuning: 0.66 lowered from 42 m to a 22 m view over campus; 0.70 moved to the road
side so the cafeteria's face (not its roof) is in frame; 0.77/0.84 moved to the open east side of
the road; 1.00 moved to 3 cm from the screen with the adaptive near plane. Re-checked at 0.63,
0.66, 0.68, 0.70, 0.735, 0.77, 0.84, 0.97, 1 and 0: screen fills the 1568×772 window at 1, the
close-up at 0 is unchanged, no console errors.
Same day, Stage 2 (scroll): `npm run build` passes (gsap 3.15, lenis 1.3; main chunk 699 kB /
192 kB gzip). Node check of the pacing table: story → scroll → story round trip error 1e-16,
monotone, ends 0 and 1; scroll per story 1.92 at the notice board and handoff, 1.69 at cards
landed and beacon launch, 0.77 between. Chrome at 1568×772 (page 6,237 px = 6 screens + end
block): the wheel pins the stage (top 0) and drives the camera; scroll 0.120 gave story 0.071
(notice-board dwell); slider to 0.6 took control without moving the page, a wheel scroll handed
it back and removed `p` from the URL; scrolling to the end unpinned the stage onto the end block;
scrolling back to 0 returned the story to 0.000 (Notice board close-up); no console errors on
the debug or plain page. Seen: with Lenis + scrub 1 + damping the camera trails the scroll by
about a second (story 0.964 wanted vs 0.880 shown), so at the very end the stage starts to
unpin before the camera finishes; Stage 5's hero handoff must sit inside the pinned range.
Same day, Stage 3 (Acts 1–2): `npm run build` passes (main chunk 716 kB / 197 kB gzip).
Playwright (Chrome, 1440×810, debug slider in control, paths and panel hidden) at story 0, 0.05,
0.25, 0.275, 0.29, 0.305, 0.32, 0.34, 0.35, 0.37, 0.40, 0.43, 0.45, 0.49 and 0.52: board
close-up with readable flyers, pins and tear-off tabs; "Scroll to explore" at 0; "Scattered
across notice boards." at 0.05; Food runner curling off the board at 0.29; paper crossfading into
the Print & bind card mid-air at 0.32; all four cards in one row under "Now in one place." at
0.37; cards spreading out at 0.43; all four landed over cafeteria, library, hostel and bus stop
with tethers under "Food, transport, printing, and more, from fellow students." at 0.49 (after
tilting the 0.50 keyframe's look up from y 2 to 5.5, which had cut the hostel card off); no page
errors. First pass found the Stage 1 camera looking away from the flyers; keyframes 0.25–0.42
were redrawn. `FlythroughDevPageTest` + `LandingPageTest`: 6 tests, 65 assertions passing, but
the run took 146 s against 12 s earlier the same day (no PHP changed in Stage 3; MySQL showed no
open test connection while it waited, so the slowdown is environmental and still unexplained).
Later found: a game using 6 GB RAM and most of the CPU had been running since 5:12 PM.
Same day, Stage 4 (Act 3): `vite build` passes (main chunk 733 kB / 202 kB gzip). Playwright
(Chrome, 1440×810, slider in control) at story 0, 0.25, 0.3, 0.49, 0.52, 0.545, 0.562, 0.565,
0.57, 0.59, 0.605, 0.625, 0.64, 0.645, 0.665, 0.67, 0.685, 0.72, 0.78, 0.80, 0.84 and 0.88:
warm board, golden reveal, sunset landing, teal dusk with the hostel window lit, the goods card
flipping edge-on to the amber Urgent Request card (0.562 → 0.57), the beacon on its beam (0.605),
two crisp amber rings with markers lit inside them (0.64), "Aina accepted ✓" with the others
dimming (0.67–0.685), the camera following Aina down the road with the trail behind her (0.72,
0.80) and at the hostel entrance next to the handoff phone (0.88); overlay lines "Need it now?",
"Send an Urgent Request." and "Someone nearby is on it." in place; no page errors. Fixed after
the first pass: the paper-to-amber crossfade showed both cards' text at once (now a flip, also
used for accept); the window glow was cut by the wall (moved 1.4 m out); the dusk sky passed
through mauve (now teal); the rings were muddy and faded too soon (thin 0.97–1 band, brighter
amber, `1 − t²` fade); the trail was lemon with a khaki band (amber core, thinner brighter edge);
the board looked sepia (afternoon light raised and made less orange). No PHP changed, so the
PHP tests were not rerun.
Same day, Stage 5 (the ending): `vite build` passes (main chunk 736 kB / 203 kB gzip). Node check
of the camera from story 0.9 to 1: it never passes through the screen (closest 2.03 cm) and never
backs away after 0.95; scroll 0.92 already gives story 1 (`END_HOLD`). Playwright, debug slider:
at 1440×810 the window is first covered at story 0.985, 2560×1080 at 0.988, 390×844 at 0.984; at
that frame, with the hero hidden, about 200 sample points of the 3D canvas are all `#173f2a`, and
with it shown all nine sample points are `#173f2a`, so the switch cannot be seen; the frame
before (0.984 at 1440) is not covered and the hero stays off. Real wheel scroll on the plain page:
at the end of the pin the hero is `is-covering`, not `inert`, its words at opacity 1; the first
Tab focuses "Browse Marketplace" with a visible amber ring; scrolling on, the stage unpins into the
green footer (page bottom 4,779 px at 810 tall). No sideways scroll at any size; no page errors.
First pass found the glowing buyer washing out the push-in, the phone at neck height, the order
card running off a 390px screen and paper covering the card text mid-change; all fixed and
re-shot (0.295, 0.31, 0.325, 0.89, 0.93, 0.96, 0.975, heroes at all three sizes).

Same day, story retold to the problem statement (group chats, trust, tracking): `vite build`
passes (main chunk 745 kB / 206 kB gzip). Playwright, debug slider at 1440×810, shots at 0, 0.05,
0.08, 0.11, 0.15, 0.19, 0.25, 0.29, 0.31, 0.315, 0.33, 0.345, 0.37, 0.45, 0.68, 0.70, 0.72, 0.76,
0.78, 0.80, 0.83, 0.86, 0.89, 0.95, 0.975 and 1.0: the phone on the planked table is readable at 0
with the buyer's question just above the bottom; at 0.08 it has been pushed near the top, at 0.11
it is gone; at 0.25 all four floating chats with their name pills stand over the field with the
table and phone in front; at 0.29 Aina's post lifts out with a green glow; at 0.315–0.345 posts
turn edge-on and the cards open out (no double text); at 0.345 three cards are in the row and the
chatter is fading; at 0.45 the landed cards show "✓ Verified student" and ratings; at 0.70 the
tracker reads "Aina accepted ✓" clear of the story line; 0.72 Paid, 0.80 In progress, 0.86
"Delivered to Block B"; at 0.975 the phone screen shows the delivered order with four ticked
steps; at 1.0 the hero shows the new facts and the delivered order card. 390×844: phone and chat
readable at 0 and 0.08; at 0.25 two of the four chats fit the narrow view (the row of cards at 0.37
was already cut at this width before; Stage 6 can frame phones separately); the 0.78 line sits
bottom right, clear of the tracker; hero fits. Seamless-ending check rerun: first covered frame
0.985 (1440×810) and 0.984 (390×844), every canvas sample under the hero `#173f2a`, no sideways
scroll. Real wheel scroll on the plain page: through the chats a median frame of 8.4 ms (95th
percentile 17.8 ms) on this machine; at the pin end the hero is covering, not inert, words at
opacity 1; first Tab is "Browse Marketplace"; scrolling back to the top rebuilds the opening
(buyer's question back on screen); no page errors or console warnings. First pass found the
tilt-up snapping just after 0.10 (look target too close), both texts showing during the
post → card crossfade, the green-less pop invisible on the cream sky, and the tracker under the
0.68 and 0.78 story lines; all fixed and re-shot. `FlythroughDevPageTest` + `LandingPageTest` on
MySQL: 6 tests, 65 assertions, passed (the full suite was not rerun: no PHP changed).

2 December, flythrough account bar and Skip intro (details in §4 "Landing flythrough"):
`vite build` passes. Playwright: at 1440×810, 390×844 and 360×640 the bar fits with no
sideways scroll (the logo-only form is kept for screens under 360px); Tab order from the top
is Log in, Register, Skip intro. Skip intro: the hero fades in over the opening frame (shot
at 150 ms shows the phone under the fading hero, no fast-forward), the hero is not inert,
`data-skipped` is cleared after the fade, focus is on the hero title, and the next Tab is
Browse Marketplace. Hero after Skip intro clears the bar and fits the screen at 1440×810,
1366×657, 1280×720, 390×844, 375×667 and 360×640 (before the fix, at 360×640 the bar covered
the hero's "SoSmart" line and the facts were cut off at the bottom). Bar readable over the
opening table, the 0.47 cards, the 0.62 night scene and the hero. Register glow (debug
slider): not glowing at 0.40, starts about 0.36 s after the slider moves to 0.47, ends after
its 1.8 s animation, does not repeat while staying in the 0.45–0.50 window, and glows again
after going back to 0.30. A mouse wheel over the Log in / Register pill still scrolls the
page (1,000 px), and Log in opens `/login`. Real wheel scroll: no errors, median frame 8.3 ms,
hero covering at the pin end, scrolling back to the top restores the opening. Blade rendered
with a signed-in user shows "Go to Marketplace" and no Register; signed out shows Log in and
Register. PHP tests not rerun (no PHP changed; the dev route does not exist in tests).

1 December, flythrough dropped at the user's request (details in §4 "Landing hero layout"): the
hero is back to one screen with the copy on the left and the stall on the right, a bit bigger; the
stall's camera is fixed, so only the tags swing with the mouse. Removed: the sticky stage, the
`data-flythrough` marker, home.css FLYTHROUGH and the flight code in `market-scene.js`
(`--stall-z` and the mouse-driven `perspective-origin` with it). Browser checks (Playwright,
Chrome): at 1366×800, 1920×1080 and 390×844 the stall is 654px wide on desktop (was about 600),
no sideways scroll; moving the mouse across the hero left `.stall-view`'s `perspective-origin` at
`327px 135px` while `--swing` went from 0 to 2.74deg; no console errors. `LandingPageTest` now
checks there is no flythrough marker. Full MySQL suite **359 tests, 1,961 assertions**.

1 December, flythrough revised (details in §4 "Landing flythrough"): bigger start, near-full-screen
end, the copy kept as a card in front of the counter, phones included. Browser checks
(Playwright, Chrome) at 1366×800, 1920×1080, 820×1180, 390×844 and 360×740, each at the start,
halfway and the end: `--fly` 0 → 0.5 → 1; the stall starts large on the ground; at the end every
tag and price is above the card and the card covers only the counter; on stacked screens the card
starts at the top with the lights behind it and the phone buttons stay on one line (no overflow at
360px); the Register button in the card is the element under its own centre at the end on desktop
and phone (clickable); reduced motion leaves the hero without `is-flying`; no console errors.
No markup or flow change in this step; full MySQL suite **359 tests** passed.

1 December, architecture change 3: one place that knows whose move it is. Before, five view
pieces (`order-head`, `order-turn`, `order-lights`, both order pages' next-step panels and
buttons) each rebuilt the order's moment from `status` plus payment status, with their own stage
lists and wording. Now `Order::step()` returns an `OrderStep` enum (eight moments, whose move,
light), `lang/en/order-steps.php` holds every word per step and viewer, `Order::stepWords()` fills
them in, and the views only print; buttons check the step. No visible change was intended: every
sentence was moved verbatim. Tests (`OrderStepTest`, new): each of the eight order/payment
combinations is exactly one step; each step's whose-move and light; `needsBuyerAction()` /
`needsSellerAction()` follow the step; the Selling badge SQL scope agrees with `step()` across all
eight; every step × viewer has word, row and panel lines; words are filled in for each viewer.
The existing `OrderTurnDisplayTest`, `TrackOrderTest`, `ManageIncomingOrderTest`,
`VerifyPaymentTest`, `MakePaymentTest` and `LeaveReviewTest` checks of the on-screen words and
buttons pass unchanged. The new tests were written before the code but could not be run red first,
because another `artisan test` process was using `sosmart_testing` at the time. Full MySQL suite
**359 tests, 1,962 assertions**; 69 routes.

1 December, landing stall rebuilt in real CSS 3D, view-only tags, desktop flythrough; stall
removed from Log in and Register (details in §4). The user reported the stall's posts sticking out
through the roof and the stall looking half 2D, half 3D (a flat trapezoid roof with posts painted
over it). Browser checks (Playwright, Chrome): landing at 1366×800, 1366×768 and 390×844 before
and after; posts sit under the roof at every width, the side walls no longer show above the roof
on a phone, no sideways scroll at 390px; the stall turns with the mouse (side walls widen on the
opposite side); the roof animation runs from `x 0deg` to the computed slope (`x 61.93deg`);
flythrough `--fly` read 0 / 0.16 / 0.50 / 0.84 / 1.00 at scroll 0 / 292 / 512 / 732 / 952 px, the
stall ends centred and whole on a 768px-high screen, then the page scrolls to the Urgent section;
on a phone and under reduced motion the hero has no `is-flying` (normal height 904px at
1366×800); the stall has 0 links; Log in shows the card alone; no console errors.
`LandingPageTest` now checks the tag is a card and not a link, the 3D camera, counter and
flythrough markers, and that Log in and Register show the count without a stall, its stylesheet
or the sign script. Full MySQL suite **353 tests, 1,866 assertions**. (A first full run the same
day showed 38 database errors while another session was editing urgent-request code and using
`sosmart_testing` at the same time; the rerun passed.)

1 December, architecture change 2: one matching rule for urgent requests. Before, "which sellers
match" was written three ways (`targetSellers()`, a private query in
`AvailableUrgentRequestController`, an inline copy in `AppServiceProvider` for the navigation
count), and `acceptBy()` never checked it: Accept was safe only because the controller looked the
request up through the feed's query. Now `UrgentRequest` owns the rule (`matchingSeller()`,
`targetSellers()`, `matchesSeller()`), `acceptBy()` checks it under the lock, the controller and
provider copies are gone, and the push job re-checks through `matchesSeller()`. User decision:
a seller who stopped matching after the feed loaded gets the message, not a 404 (own request and
unknown ids stay 404). Tests (`AcceptUrgentRequestTest`, written first and seen failing): the
three ways agree across nine cases; `acceptBy()` called directly refuses a seller whose only
item was paused after loading; over HTTP an opted-out seller and a seller who paused their
item after viewing the feed get the message with no order and the request still active; own
and unknown ids are 404; the navigation count and feed agree with own, expired, closed and
other-category requests present. The seeder's direct `acceptBy()` uses Danish, who has available
printing items and the default `isAvailable = true` (checked by reading; not re-run). Note: a
first full run failed with "table already exists / doesn't exist" because another `artisan test`
process (not started by this session) was migrating `sosmart_testing` at the same time; rerun
alone after it finished. Full MySQL suite **354 tests, 1,860 assertions**; 69 routes.

1 December, architecture change 1: ordering is decided under the item lock (approved on the
architecture plan page). Before, `OrderController::store` checked own/paused/seller-verified and
`Order::fromItem()` then locked the item without re-checking, so an item paused, removed
or deleted in between could still be ordered. An admin-removed item showed "This seller is not
currently accepting orders" (blaming the seller), and a deleted one gave a 404. Now
`Item::orderRefusalFor()` is the one rule, asked by the item page and by `fromItem()` on
the locked row; `ItemNotOrderable` carries the reason; the controller only shows its message;
the order route binds `withTrashed()`; the unused `Item::isOwnedBy()` was removed. Tests
(`PlaceOrderTest`, written first and seen failing): over HTTP, admin-removed and deleted items
report "withdrawn", a suspended seller reports "not accepting orders", own and paused items
assert their exact messages; at model level, an item object loaded while orderable is refused
after another copy pauses, removes or deletes it, or suspends its seller, and a direct own-item
call is refused; the page and checkout share the reason. `ManageItemTest`'s deleted-item
order now expects the message instead of 404. The development seeder places no order the rule
refuses (checked by reading it; not re-run on the dev database). Full MySQL suite **351 tests,
1,813 assertions**; 69 routes.

24 November, profile trader card (details in §4 "Trader card"). Browser checks (Playwright,
Chrome): Aina at 1280 px (3 live items, ★ 4.5 (2), urgent On, QR clipped at the side; typing
"Nur Aina Sofea" set the card to that name with initials "NA"); Arif (buyer only) at 390 px
("Campus buyer", empty QR slot under the card, shortened so it does not push the form down; no
sideways scroll). Tests (`ManageProfileTest`): a buyer-only card with initials, the invitation and
the `#qr_code` slot, no seller figures; a seller card with one live item (a paused one not
counted), "No reviews yet", urgent On and the clipped QR image. Full MySQL suite **342 tests,
1,789 assertions**.

24 November, phone tab bar fix and Log in / Register in the market (details in §4). The user
declined dark mode. **Tab bar:** at 390 px, four of five tabs were covered by item cards
scrolling beneath (a step-1 regression: `view-transition-name` on the header made it a stacking
context). After `z-index: 60` on the header, every tab hit-tested as itself on Home, My orders,
Selling, Urgent, an item page and Profile, at two scroll positions each. **Auth pages:** the scene
markup, styles and script were moved out of the landing page into `partials/market-scene`,
`market-scene.css` and `market-scene.js` (landing checked unchanged: scroll and swing variables
update, no console errors). Browser checks: Log in at 1366×768 (stall fully on the ground, sign
"Welcome back", lamps widened while the email field has focus); Register at 1366×768 (typing
"Aina Sofea" set the sign to "Welcome, Aina"); both at 390 px (form then stall, a lone third tag's
string runs to the far post, no sideways scroll). First attempts fixed on the way: six tags made
the stall run off a laptop screen (now three), and the string lights sat on the tall Register
card (now behind the form). Tests (`LandingPageTest`): Log in/Register render the scene, the scene
stall, the sign and the script; Log in's sign says "Welcome back" without stall-sign.js, Register's
starts at "Welcome" with it; Verify (pending-email session) shows the scene and no stall. Full
MySQL suite **340 tests, 1,774 assertions**.

24 November, user fixes and app-wide motion step 4 (empty scenes; details in §4). Fixes: the
landing urgent card's megaphone was clipped (outer wave reaches x≈69 in a 64-wide viewBox; now
`0 0 72 48`, 72px); the stall heading "Just in" read as unclear slang, now "Newest items"
(also on Log in/Register); the main navigation shifted sideways between long and short pages
because of the Windows scrollbar, fixed with `scrollbar-gutter: stable`. The receipt upload issue
the user reported was resolved on their side (not reproducible in Chrome at 1280 or 390 px).
Browser checks (Playwright, Chrome): every scene rendered on a real empty page: tag (Aina, search
"zzqqxx"), bag (Aina, cancelled orders; redrawn from a one-handle bag that read as a bucket),
megaphone (Aina, Available work and Accepted requests), stall (Arif, My items), bell (Mei Ling,
cancelled incoming orders); landing megaphone shows all three waves; no console errors. Tests:
`OrderTurnDisplayTest` empty buyer/seller lists show the bag and bell; `BrowseItemsTest` no
matches shows the tag; `LandingPageTest` sees "Newest items" and not "Just in". Full MySQL
suite **338 tests, 1,759 assertions**.

24 November, app-wide motion step 3 (order lights; details in §4 "Order lights"). User asked for
every change from now on to be as creative as possible. Browser checks (Playwright, Chrome):
buyer order #41 at 1280 px (Placed lit with 2:19pm, Accepted breathing peach for "Pay Aina");
seller copy of #41 (current bulb yellow, not their move); completed #11 (all lit, times under
Placed/Paid/Delivered); cancelled #15 (dark dashed string); My orders rows with mini strings;
phone 390 px for #11 and My orders (labels fit five across, no sideways scroll); no console
errors. Tests added to `OrderTurnDisplayTest`: bulbs lit to the current stage with the real placed
time and `is-yours`; completed all lit with `is-complete`, cancelled all off with `is-cancelled`;
buyer and seller lists carry the mini string at the right stage. Full MySQL suite **338 tests,
1,754 assertions**.

24 November, landing stall redrawn and app-wide motion step 2 (Urgent Request moment). **Stall:**
the user found the 3D stall awkward. It mixed a perspective-turned object into a flat, front-on
scene, and read as a billboard on two legs. Now `.stall-scene` (replacing `.stall-3d`) is drawn
front-on like the scene: a striped canopy cut to a trapezoid (it slopes away), the scalloped
valance, two posts to the ground, a shaded back wall with the lamp, tags hanging from two strings
strung between the posts (the string piece is on the list item, the card swings from it), and a
counter whose purple cloth reads "Just in". No 3D turning; `--sp`, `--stall-rx/ry` and the
perspective were removed. Tags and lamp still swing with `--swing`. **Urgent:** see §4 "Urgent
Request moment". Browser checks (Playwright, Chrome): landing at 1440 and 390 px (no sideways
scroll); a request raised with `UrgentRequest::raise()` in tinker (no push queued) by Arif
(dev request **#30**), Arif's page open while Aina accepted in a separate session (order **#41**):
within 5 s Arif's page reloaded to Accepted and the stamp landed; a reload did not replay it;
dial and drain bars rendered; no console errors. Tests: `AcceptUrgentRequestTest` checks the
dial, watcher marker and script on an active request, the stamp and no watcher once accepted, and
the time bar and accept hook on Available work; `LandingPageTest` uses `stall-scene`. Full MySQL
suite **335 tests, 1,736 assertions**.

24 November, app-wide motion step 1 (page transitions, press feedback, busy submit, dialog
entrance; details in §4 "Motion rule"). New file `public/js/submit-busy.js`, loaded by the guest,
app and admin layouts. Browser checks (Playwright, Chrome, 1280px): going from `/browse` to
`/items/12` fired a view transition (`pageswap` reported one) and both pictures were named
`item-12`; on Log in, one click, a forced second click and Enter while the POST was held for
3 s sent **one** POST; the busy spinner renders white on Place order and purple on Log out with
the buttons keeping their size; no console errors. Tests added to `BrowseItemsTest`: card and
item page share the transition name; guest, signed-in and Admin layouts load the guard. Full
MySQL suite **335 tests, 1,726 assertions**.

23 November, landing hero in depth (user request: the stall looked flat; references
firewatchgame.com's layered parallax and bikebear.com.my's scroll motion). User chose **2.5D in
plain CSS + parallax** over Three.js/WebGL or GSAP, and **landing page first**. The hero
(`[data-scene]` in `welcome.blade.php`) is now a pasar malam at dusk drawn in layers: sky with
a setting sun, campus blocks and coconut palms, a row of canopy stalls with lamps, the ground, and
string lights in front. `partials/stall` takes an optional `depth` flag that adds `.stall-3d`
and a hanging lamp; `stall.css` (DEPTH section) turns the stall 16deg to face the copy with
`perspective`/`preserve-3d`, folds a 46px left side back 90deg, tips the awning forward 38deg,
and floats the tags 26px off the board. Log in and Register keep the flat stall. `home.js`
(SCENE section) only writes CSS variables, in one `requestAnimationFrame` loop that stops when
everything settles: `--scroll` moves each layer at its own `--speed` (parallax), `--sp` turns
the stall to face the visitor while scrolling, `--px/--py` (mouse, desktop only) shift the
layers and lean the stall, and `--swing` is a spring pendulum pushed by scroll and mouse speed
that swings the tags. Load sequence: campus and stalls rise, lights drop, stall rises, awning
unrolls, tags drop; lamp glows breathe slowly (no flashing). At ≤900px the copy and stall do not
parallax (they would slide into each other). Everything is still under `prefers-reduced-motion`;
without JavaScript the scene is a still picture. Viva: CSS `perspective` and `translateZ` give
real depth with no added library, so the page stays fast on a student's phone.
`LandingPageTest` checks the scene and 3D stall on `/` and the flat stall on Log in/Register. Full MySQL suite **333 tests, 1,716 assertions**. Renders checked at
1440, 1366 (also reduced motion) and 390 px (no sideways scroll, no console errors).

23 November, design review step 4. **Reviews:** item detail shows a card only for a review with
text; star-only ratings among the loaded reviews become one line ("★ 4.5 from 2 ratings with no
written comment"), so "No written comment was added." cards no longer stack. **Delete:** the red
Delete button and its confirmation dialog moved from every My items row to a "Delete this
item" panel at the foot of the Edit page (`modal.js` now loads there, not on My items); the
row keeps Edit only. **Labels:** the student-facing small headings ("Order details", seller card,
buyer note) and urgent status badges are sentence case, not uppercase (Admin tables keep theirs);
em-dash hints became brackets ("Notes for seller (optional)", option "Name (RM10.00)", payment
and profile photo hints); the order panel's "per bnw · Pay after seller accepts" reads "per bnw.
You pay after the seller accepts." Tests: `PlaceOrderTest` star-only summary;
`ManageItemTest` delete dialog on the edit page and none on the rows;
`SystemRegressionTest` checks the escaped title in the edit-page dialog. Full MySQL suite **333
tests, 1,709 assertions**. Renders checked at 1280 px: item detail, My items, Edit item.

23 November, design review step 3. **Stall:** the awning is pink-red and peach (`--awning-soft:
var(--warm)`), no white; the landing page sits on the app's lilac `--bg`, not white.
**Category colours:** `.cat-food/.cat-print/.cat-car/.cat-box` in `main.css` set `--cat-bg` /
`--cat-ink`; item cards, item detail, My items, order rows and the stall's tag icons use
them (peach when a category has none), replacing the single peach/lilac by service/product. A
item with no photo shows a 150px category band on its detail page instead of a 290px empty box;
the nested `<main>` inside the app layout's `<main>` on item detail is now a `<div>`. **Item
form:** Photo is the first field, in a frame that previews the chosen file
(`public/js/item-photo.js`, `URL.createObjectURL`); the error summary lists it first; Price is
full width; labels read "Price (RM)", "Per (optional)", "Category (service)". **Labels:**
`.eyebrow-label` is sentence case (no uppercase, no tracking) everywhere; the urgent list pages
lost their eyebrows. **Urgent:** My requests and Available work use a calm page heading with a
small pink-red symbol (the Create form keeps its pink-red block); the sub-navigation is printed
for sellers only, so a buyer no longer sees one lone tab; the empty state invites a request; an
expired request's word is 2.2rem and the panel offers "Post a new request". **Empty states:**
`.empty-state-icon` gained its missing base style (52px tile). **Footer:** the signed-in footer
matches the guest one ("SoSmart. Buying and selling between UiTM students."). Tests added:
buyer-only urgent page has no sub-navigation, expired request offers a new one, item form asks
for the photo first. Full MySQL suite **332 tests, 1,697 assertions**. Renders checked at
1280 px: Home feed, item detail, My requests (buyer), expired request, My items and New
item (seller), Available work.

23 November, design review step 2: Log in, Register and Verify. The stall drawing moved to
`partials/stall` + `stall.css`; its query moved to `App\Services\Stall::snapshot($n)`, used by
`HomeController` (6 tags) and `LoginController@create` / `RegisterController@create` (4 tags).
Log in and Register are now two columns: the form in a white `.auth-card` on the lilac page, the
stall beside it with "N items from N sellers, open now." (under the form at ≤900px). Verify
uses the same card, centred, with no stall. `autofocus` became `data-autofocus`, which
`form-errors.js` focuses only when there is no server error and the pointer is fine (desktop);
checked with Playwright mobile emulation that no field takes focus on a phone. The register label
"Matric number — 10 digits" now reads "Matric number (10 digits)". The signed-in header logo now
links to `/` instead of `/browse` (`BrowseItemsTest` updated). `LandingPageTest` gains the
login/register stall test and the signed-in landing test. Full MySQL suite **331 tests, 1,688
assertions**. Renders checked at 1440 px and 360 px (no sideways scroll).

23 November landing page redesign (first step of the design review; other screens follow).
`/` is now served by `HomeController` (was `Route::view`). The hero is the logo's market stall
drawn in CSS (pink-red and white awning, purple board, two legs), with the six newest
`Item::available()` rows hanging as price tags: title, category, price on a yellow
pasar-malam price card (`#ffd23f`, landing only), unit. No seller names are shown to visitors.
Live counts: available items, their sellers, and live urgent requests (shown only when above
zero). Below: an urgent-request section with a picture of the request card, and a numbered
three-step payment section (a real sequence). Copy is plain English with campus detail (nasi
lemak, KTM, Kolej Melati, DuitNow); **all system copy stays in English** (user decision, 23 Nov).
The lilac app background stays as it is. Removed: the ALL-CAPS eyebrow, the one coloured phrase in
the headline, and the three icon feature cards. Motion: one load sequence (awning unrolls, tags
drop and swing), tags straighten on hover, and the megaphone waves call three times when the
urgent section scrolls into view (`public/js/home.js`, IntersectionObserver). All of it is off
under `prefers-reduced-motion`. Guest layout: `<main id="main-content">`, skip link,
`theme-color`, and the footer reads "SoSmart. Buying and selling between UiTM students." (no CSP650 line).
`main.css` body gets `touch-action: manipulation`. New `LandingPageTest` (real item shown,
paused item and seller name hidden, empty-stall message). Full MySQL suite **329 tests,
1,667 assertions**. Renders checked at 1440 px and 360 px (no sideways scroll).

19 November speed and colour pass. **Speed:** measured before changing anything: `GET /up`
(no app code) 230–390 ms, `/` and `/login` 275–600 ms. Signed-in pages spend only 1–37 ms in
2–14 queries (no N+1), and `/browse` rendered twice in one process took 1,260 ms then 19 ms.
The cause was OPcache being off in Laragon's `php.ini`; it is now enabled (backup
`php.ini.bak-2026-11-19`), and timings are re-measured after an Apache restart. The header logo now
uses `images/sosmart-logo-small.png` (162 px, 10 KB) instead of the 1254 px, 257 KB original,
which stays as the source. **Colour:** lilac page `--bg #f6f2fc`, white cards with
`--shadow-card`, white header with `--shadow-bar`, footer on `--base`, filter track `#ece4f8`, white
search bar and empty state (main, header, components, items, orders, selling,
urgent-requests and profile CSS); Admin unchanged. **Fix:** `Order::sourceLabel()` printed the
class name ("UrgentRequest: Transport"); it now reads "Urgent request: Transport". Tests:
`AcceptUrgentRequestTest` asserts the readable label; `BrowseItemsTest` points at the small
logo. Full MySQL suite **327 tests, 1,654 assertions**. Renders checked: Home and Incoming orders
at 1280 px; My orders, Profile, create urgent request and an order page at 390 px; login; Admin
dashboard (unchanged).

12 November rename to **SoSmart** (Student Marketplace with Urgent Request System; feature
Emergency Broadcast → Urgent Request): `Broadcast` → `UrgentRequest` in the model, three
controllers (`UrgentRequestController`, `AvailableUrgentRequestController`,
`Admin\UrgentRequestMonitorController`), `SendUrgentRequestPush`, `UrgentRequestPush`, views
(`urgent-requests/`, `admin/urgent-requests/`, `partials/urgent-request-nav`), `urgent-requests.css`,
`urgent-request-countdown.js`, `urgent-request-price.js` (was `broadcast-offer.js`), routes
(`/urgent-requests…`, names `urgent-requests.*`, `admin.urgent-requests.*`) and tests
(`PostUrgentRequestTest`, `AcceptUrgentRequestTest`, `UrgentRequestPushTest`). Migration
`2026_11_12_000002_rename_broadcasts_to_urgent_requests` renames the table and
`orders.broadcast_id` → `urgentReqID` (drops and recreates the CHECK `orders_source_xor`,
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
`broadcast_responses` dropped and UNIQUE(`orders.urgentReqID`) added by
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
list, create, available work, My items, Incoming orders, new item, profile). Two fixes:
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

11 November UI/UX enhancement step 5 (remaining student screens): item detail on a phone now
reads picture → title → price and order panel → description → reviews (`display: contents` on the
content column with `order` and full-width children), with “Place order … RM5.00” on the button
(`#orderTotal` still updated by `order-total.js`) and the button sticky above the tab bar; desktop
keeps the two-column layout. Pay page: shorter copy, the amount as the lilac hero block above the
QR, “Upload receipt”. My items rows: peach thumbnail, badge on the first line, Edit/Delete on a
second line on phones. Profile panels, item cards, pay/item/selling status colours and the
attention banner lose their shadows and last green/amber values. Login and register needed no
change. Full MySQL suite **337 tests, 1,720 assertions**. Renders checked at 390px (item, pay,
My items, profile, login, register) and 1280px (item).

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
it) carries `aria-current`, and the items heading reads “My items”; both Urgent request list
pages print the amber sub-nav before the hero while the request detail page prints none; Home,
My orders and Profile print no sub-nav. Visual check (the Chrome extension was not connected):
pages were rendered through the Laravel kernel as seeded users with an in-memory session (GET
only, nothing saved) and captured with headless Edge — desktop 1280px for Incoming orders, My
items, Available work and My orders; phone 390px (inside a 390px iframe, because Edge will not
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
no category and compensation −5 shows “2 things need fixing” linking `#categoryID` and
`#compensation`, marks the card group, and prints the error before the hint; an item with an
empty title and an empty option name links `#title` and `#options_0_name` (old `option_name_0` id
gone); empty registration reads “4 things need fixing” in field order; one profile error reads in
the singular; a wrong current password reopens the dialog, turns the box red and adds no details
summary; a clean page has no summary or `has-error`; a review without a rating marks the stars;
the stale-receipt hint no longer says “Reload”; a missing QR file gets the plain message. Browser
check as Arif (validation failures only, nothing saved): the urgent request summary was focused on load,
its compensation link focused the field with a red outline, choosing a card cleared the red cards,
and an empty QR upload scrolled the page to the QR box (scrollY 756) and focused it. Not checked:
phone width, the item form's Add choice button in a browser (its ids changed; the template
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
heading is “Users” and “Manage users” no longer appears; the item moderation test now expects
the “Products and services” heading and sidebar label. Labels only; no route, flow or schema
changed. No browser visual check was done.

28 October ERD documentation update: read-only check of development MySQL `sosmart` confirmed
`items.itemDeletedAt` (timestamp, nullable, default NULL), no `notifications` table, and 21
applied migrations. `docs/relationship-erd.html` now shows 14 table cards and 18 relationships
(notifications card, its dashed link and the dashed-line legend removed; `itemDeletedAt?` added to
items; “one editable offer” corrected to “one final offer”); its embedded script passed
`node --check`. `docs/data-model.html` adds `itemDeletedAt` to the Item domain class, design
class, ERD box and dictionary (75 columns, 21 migrations). Headless Edge screenshots of both
pages showed the changed cards rendering without overlapping lines.

27 October supervisor-driven scope update (Manage Product and Service CRUD with pause/resume on
the edit page and seller soft delete; Update Offer removed; Notifications inbox removed and
push setting moved to Profile; dev images replaced): full MySQL suite passed **304 tests,
1,541 assertions** in **30.6 seconds**. Focused runs: items/moderation/orders/tracking/admin
monitoring **87 tests, 484 assertions**; urgent request posting/response/acceptance/push **44 tests,
231 assertions**; profile/push/account-status/login/urgent request **87 tests, 412 assertions**. The 13
`ViewNotificationsTest` tests were deleted with the feature; new tests cover the edit-page
pause/resume, themed delete dialog, soft delete with orders, marketplace/edit/order 404s after
deletion, urgent request non-matching, protected category, refused second offer, read-only sent offer,
profile push setting for sellers only, and `/notifications` 404. The 5 Node browser-behaviour
tests pass with the worker now opening `/urgent-requests/available`. Development database `sosmart`:
migrations `2026_10_27_000001` (items `itemDeletedAt`) and `2026_10_27_000002` (drop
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
Added item options, order choice snapshots, item/review moderation and composite uniqueness;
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

Latest full MySQL suite, after admin pagination, item options, stale-form compatibility and the
development-data reset:

```text
281 tests passed
1,406 assertions
73.861 seconds
```

Focused option + pagination run: **65 tests, 377 assertions** before one legacy empty-form
expectation was adjusted; the corrected Manage Item run passed **23 tests, 80 assertions**.
Focused stale-form regression + Manage Item run: **30 tests, 109 assertions**.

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
| `BrowseItemsTest` | UC06 feed, empty state, search, category and N+1 ceiling | 15 |
| `PlaceOrderTest` | UC07 including item choices, option ownership/snapshots, detail reputation, review visibility/escaping and price tampering | 15 |
| `TrackOrderTest` | UC09, ownership/IDOR, thumbnails and buyer open count | 18 |
| `MakePaymentTest` | UC08 and private receipt storage | 17 |
| `ManageItemTest` | Manage Product and Service: single/multi-price validation, option replacement, ownership, edit-page pause/resume, themed delete and soft delete | 29 |
| `ManageIncomingOrderTest` | UC12 | 15 |
| `VerifyPaymentTest` | UC13, stale actions, rollback, badges and themed confirmation | 20 |
| `PostUrgentRequestTest` | Create Urgent Request: expiry ownership, targeting via Available work, no notification table, privacy | 11 |
| `AcceptUrgentRequestTest` (replaced `RespondToBroadcastTest` and `AcceptBroadcastResponseTest` on 12 November) | UC19/UC20: matching feed with buyer price, direct-URL guards, exact order at buyer's price, first seller wins, expired refusal, UNIQUE backstop, buyer sees who accepted, nav count | 15 |
| `UrgentRequestStatusTest` | (25 Dec 2026) PHP and SQL give the same status in eight situations, counts add up, buyer and Admin tabs agree, old `closed` link falls back, one status on the Admin page | 5 |
| `LeaveReviewTest` | UC10 validation, ownership, finality, safe display and derived seller rating | 12 |
| `ManageUserAccountsTest` | UC17 admin gate, 10-row pagination, search/filter, profile, transitions, stale forms and account protection | 13 |
| `ModerateMarketplaceContentTest` | UC18 admin gate, 10-row item pagination, item/review tombstones, rating, urgent request targeting, category CRUD and stale actions | 14 |
| `MonitorTransactionsTest` | UC19 dashboard KPIs, exact totals, order/payment filters, effective urgent request expiry, private evidence and read-only boundaries | 11 |
| `SystemRegressionTest` | malformed input, suspended sellers, replacement-file safety | 7 |
| `TelegramLinkTest` | (19 Dec 2026) Connect Telegram gate, admin exempt, link code and URL, getUpdates linking, codes kept for other students, offset confirmation, Telegram down, blocked bot clears the chat, Profile test message, demo link command | 15 |
| `TelegramAlertsTest` | (19 Dec 2026) each of the 11 alerts reaches the right person with the right words and a link, matched sellers only, refused actions and unlinked students send nothing, one send per event across requests, Telegram down does not stop an order | 16 |
| `SwitchRolesTest` | (19 Dec 2026) Set up selling for Sell-only students, QR upload, buy instead, Both may skip, last-role and unfinished-order rules, live request blocks stop buying, stopped seller hidden from Home and urgent work, start again, seller-only cannot order/post, item page notice | 18 |
| Feature + Unit example smoke tests | base application | 2 |

Browser checks have covered auth, Buyer Home, category/search results, profile, buyer orders,
order thumbnails, seller item/order pages, the Needs attention filter, and the themed payment
confirmation dialog. UC14 browser checks covered navigation, empty state, the category form and
fixed five-minute explanation. UC15 browser checks covered the seller sub-navigation and matching
empty state. UC16 browser checks covered the buyer request-detail and expired/no-offer state
without changing development records. Passing tests are evidence for
covered cases, not proof that no possible bug exists. Stale-state tests simulate
outdated forms/models; they are not a multi-user load test. Latest browser checks did not mutate
real development payments and did not send a live OTP.
UC17 browser checks covered the account directory, unverified student profile and themed verify
dialog without changing development account status.
UC18 browser checks covered item moderation, category management, review filtering and the
themed review-removal dialog without changing development moderation state.
UC19 browser checks covered the dashboard, paginated order/payment table, urgent request monitor,
urgent request offer history and converted-order detail without changing development transaction state.
UC05 visual-alignment browser checks covered its desktop header, dependable-inbox panel, filter
tabs and zero-notification empty state. Populated rows for every implemented notification type are
covered by the focused feature suite.
Buyer 05 browser checks covered a populated seller-review page, live quantity change from 1 to 2
with RM0.10 changing exactly to RM0.20, and the paused-item notice with no order form.
Shared-width browser checks covered Buyer Home, My Orders, Urgent request, Selling and Notifications at
1200px. The Admin dashboard and orders table were checked at a 1920px viewport: its 245px sidebar
remained flush left while the 1660px content column and 1564px table used the remaining workspace.

---

## 13. Development seed data

Seeded accounts use password `password`.

| Account | Role/test purpose |
|---|---|
| `rahman@uitm.edu.my` | admin; student areas should return 403 |
| `aina@student.uitm.edu.my` | buyer + seller, QR; Cornflake Madu (66g), Jagung Cup (three toppings), Pasar Malam Jasin Food Run, Calculus I Textbook (Used), Gula Melaka Block (500g) |
| `danish@student.uitm.edu.my` | buyer + seller, QR; Black and White A4 Printing (one-/double-sided), Report Comb Binding, A2 Poster Printing (paused), A4 Laminating; pickup at Gemala C |
| `meiling@student.uitm.edu.my` | buyer + seller, QR; Student Grab from UiTM Jasin (six destinations), Pulau Sebang (Tampin) Station Drop-off, Asam Pedas Melaka Lunch Run, Mini F1 Car Brick Keychain (four colours) |
| `arif@student.uitm.edu.my` | buyer only, no QR; not-yet-seller paths |
| `farah@student.uitm.edu.my` | buyer + seller, urgent request opt-out, a designed SAMPLE DuitNow QR card (`demo-images/farah-duitnow.png`, 1200x1380, copied by `DevelopmentSeeder` instead of a placeholder); the only seller with real photos (five items: nasi lemak, pens, colour printing with three options, roti canai supper run, KLIA run) |
| `nurul@student.uitm.edu.my` | unverified account gate |

Since 15 December 2026 the marketplace part comes from `Database\Seeders\DemoMarketplace`
(also run by `php artisan sosmart:reset-demo`, §3). The catalogue was made Melaka-friendly the
same day, modelled on adverts from the user's UiTM Jasin Telegram groups (student Grab price
list, Gemala C printing, cornflake madu COD to the lobby, jagung pre-orders, clear-stock
keychains): 18 items, one paused, so 17 show on Home. Choices such as page sides, destinations
(Merlimau RM10, Terminal Merlimau RM12, Jasin town RM15, Melaka Sentral / AEON Bandaraya RM28,
Muar Sentral RM30, Klebang RM40) and toppings are item options, with the cheapest as the item
price. The adverts' WhatsApp links and phone numbers were left out on purpose: on SoSmart the
order is how a buyer reaches the seller. There are 14
**completed** orders between the seeded students over the last 20 days, 12 of them reviewed.
Each order is walked through the real model methods (order, accept, payment, verify, deliver,
receive) and then backdated, so the dashboard's top sellers, top items and 14-day chart have
data. There are no open orders and no urgent requests, so hand-registered accounts start clean.
Farah's photos come from Unsplash (Unsplash License; `database/seeders/demo-images/CREDITS.md`);
other items keep the category icon. `PlaceholderMedia` draws the QR codes and the seeded
receipts, which are not payable codes or real receipts. Before the first reset the development
database and files were backed up to `storage/app/db-backups/` (`sosmart-before-reset-2026-12-15.sql`
and `files-before-reset-2026-12-15/`).

---

## 14. Known gaps

1. Not a gap, but often asked: urgent
   requests expire without a scheduled job (§6), and the five-minute limit is supported by a
   student Google Form (23 December 2026, 51 responses): 87.5% of buyers would still wait and
   69.2% of sellers could respond (report section 4.1.3).
2. Desktop remains the primary FYP target. The main student screens were checked at 390px and
   360px on 2 November 2026 (navigation, order lists, Selling, Urgent request, Profile, an order page);
   the Admin workspace and the remaining forms have not been checked at phone width.
3. `docs/stack-explained.md` is old brainstorming and may mention Tailwind. Do not use it
   as implementation truth. `docs/data-model.html` was reconciled with the live schema on
   6 October 2026; it deliberately excludes the notification and push-subscription tables (both
   since dropped).

---

## 15. Reference documents and authority

| File | Role |
|---|---|
| `SystemContext.md` | single working agreement, current design, progress and known gaps |
| `database/migrations/` | authoritative schema/types/constraints |
| `routes/web.php` | authoritative application routes |
| `docs/web-prototype.html` | 26-screen desktop visual reference; not automatic feature approval |
| `docs/use-case-diagram.html` | use-case diagram and traceability; currently the most reliable old design document |
| `docs/data-model.html` | live-schema-verified domain/design/ER diagrams and dictionary (6 October 2026, updated 28 October 2026 for `items.itemDeletedAt` and the dropped `notifications` table); excludes push subscriptions and Laravel infrastructure |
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
- Do not let `sellers.isAvailable` hide normal items.
- Do not accept owner, seller, agreed price, payment status, or order status from request input.
- Do not make public URLs for payment receipts.
- Do not expose controls for unfinished features as if they work.
- Do not reintroduce Tailwind, Alpine, Vite, a frontend framework, or a build step. The one
  exception is the landing flythrough's Vite bundle (§3 Front-end rules); do not route any other
  page's CSS or JS through it.
- Do not use SQLite for the test suite.
- Do not skip focused and full regression testing after a flow change.
- Do not claim a scheduled behaviour exists merely because its query scope or constant exists.
- Do not let an admin remove an item or suspend a student while an order on it, or with them,
  is still open (`pending`, `accepted`, `in_progress`, `delivered`).
- Do not treat old `docs/` material as more authoritative than current migrations/code.
