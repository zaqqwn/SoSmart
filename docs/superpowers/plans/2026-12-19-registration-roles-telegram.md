# Registration, Roles and Telegram Link Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Matric-only registration, ID-only login, a required Telegram link, and Buy/Sell/Both roles a student can switch.

**Architecture:** Laravel 13 controllers + Blade + plain CSS/vanilla JS (house style). Telegram is
reached with Laravel's `Http` client from one service class; linking uses `getUpdates` polling,
so no webhook or public URL. One middleware (`setup`) sends a student who is not set up
(no Telegram, or no usable role) to the right setup page.

**Tech Stack:** PHP 8 / Laravel 13, MySQL (`sosmart_testing` for tests), Telegram Bot API.

**Spec:** `docs/superpowers/specs/2026-12-19-registration-roles-telegram-design.md`

## Global Constraints

- ERD camelCase names for every new column and form field (`telegramChatID`, `buyerActive`,
  `sellerActive`, `loginID`, `roleChoice`).
- UI copy in English. No Tailwind, Alpine, Vite or build step.
- Student email is always `<matricNo>@student.uitm.edu.my` (lowercase), still stored in `userEmail`.
- Login is ID only: students by `students.matricNo` (10 digits), admins by `admins.staffID`.
- `telegramChatID` is nullable and **not** unique.
- Never commit (user rule). Never print `TELEGRAM_BOT_TOKEN`.
- After each task: focused tests, then `php artisan test` (full MySQL suite) passes.
- Update `SystemContext.md` (affected sections) in the same task.

## Review Focus

1. Several students press Start before any of them taps "I've pressed Start": one `getUpdates`
   call must cache every code it sees, so the others still link (Task 3 test
   `test_codes_of_other_students_are_kept_for_their_check`).
2. Student taps "I've pressed Start" without pressing Start: friendly "We haven't seen your
   Start yet" message, nothing saved (Task 3 `test_check_without_start_shows_message`).
3. Sell-only student logs out before uploading the QR: next login lands on Set up selling
   (Task 4 `test_sell_only_without_qr_is_sent_to_setup_after_login`).
4. Seller turns selling off with an unfinished order: refused with a reason, nothing changes
   (Task 4 `test_cannot_stop_selling_with_open_order`).
5. Telegram API unreachable during linking or test message: message shown, no 500
   (Task 3 `test_telegram_down_shows_message`).

---

### Task 1: Matric-only registration

**Files:**
- Modify: `app/Http/Controllers/Auth/RegisterController.php`
- Modify: `resources/views/auth/register.blade.php`, `public/js/register-validation.js`
- Test: `tests/Feature/Auth/RegistrationTest.php`

**Interfaces:**
- Produces: `RegisterController::store` accepts `userName`, `matricNo`, `userPass`,
  `userPass_confirmation`, `roleChoice` (`buy|sell|both`, required). `userEmail` is no longer a
  field. Rows created: `users`, `students`; `buyers` for buy/both; `sellers` (qr null) for sell/both.
  (Task 4 relies on the sellers row with null QR meaning "selling not set up yet".)

- [ ] **Step 1: Update tests.** Existing registration tests drop `userEmail` and add
  `roleChoice`. New tests:
  - `test_email_is_built_from_matric`: post matric `2025123456` → user `userEmail` =
    `2025123456@student.uitm.edu.my`, OTP mail sent to that address.
  - `test_buy_creates_buyer_only` / `test_sell_creates_seller_without_qr_only` /
    `test_both_creates_both_rows`.
  - `test_role_choice_is_required`: missing → error on `roleChoice`.
  - `test_matric_already_registered_is_rejected`: existing matric → error on `matricNo`
    ("That matric number is already registered.").
- [ ] **Step 2: Run** `php artisan test tests/Feature/Auth/RegistrationTest.php` → new tests FAIL.
- [ ] **Step 3: Implement.** Remove the email field and its rules; derive the email after
  validation. Add `roleChoice` rule `required|in:buy,sell,both` with message
  "Choose whether you want to buy, sell or both." Form: replace the email input with a read-only
  hint that updates live ("Your code goes to 2025123456@student.uitm.edu.my") and three radio
  cards Buy / Sell / Both. Drop email checks from the live-validation JS.
- [ ] **Step 4: Run** the file again → PASS; then full suite → PASS (fix other tests that post
  `userEmail` to `/register`).

### Task 2: ID-only login

**Files:**
- Modify: `app/Http/Controllers/Auth/LoginController.php`, `resources/views/auth/login.blade.php`,
  `app/Http/Middleware/EnsureAccountIsActive.php` (error key), `database/seeders/DevelopmentSeeder.php` (report)
- Test: `tests/Feature/Auth/LoginTest.php` (+ any test posting `userEmail` to `/login`)

**Interfaces:**
- Produces: `/login` takes `loginID` + `userPass`. Errors are keyed `loginID`.

- [ ] **Step 1: Update tests.** Replace `userEmail` with `loginID` in login posts. New:
  - `test_student_logs_in_with_matric` (`2021456789` → `/browse`).
  - `test_admin_logs_in_with_staff_id` (`STAFF001` → `/admin`).
  - `test_email_is_not_accepted_as_login_id` (`aina@student.uitm.edu.my` → error
    "Those details do not match our records.").
  - `test_login_id_is_trimmed` (`" 2021456789 "` logs in).
- [ ] **Step 2: Run** `php artisan test tests/Feature/Auth/LoginTest.php` → FAIL.
- [ ] **Step 3: Implement** `private function emailForLoginId(string $id): ?string` in
  LoginController: 10 digits → `Student::where('matricNo')`'s user email; otherwise
  `Admin::where('staffID')`'s user email; then the existing `Auth::attempt` on that email.
  Unknown ID → same single error message. Label "Student ID / Staff ID". Seeder report line:
  `name  matric-or-staffID  status  roles`.
- [ ] **Step 4: Run** → PASS; full suite → PASS.

### Task 3: Required Telegram link

**Files:**
- Create: `database/migrations/2026_12_19_000001_add_telegram_chat_id_to_users.php`
- Create: `app/Services/Telegram.php`, `app/Http/Controllers/TelegramLinkController.php`,
  `app/Http/Middleware/EnsureStudentIsSetUp.php`, `resources/views/setup/telegram.blade.php`,
  `app/Console/Commands/LinkDemoTelegram.php`
- Modify: `config/services.php`, `.env.example`, `phpunit.xml`, `bootstrap/app.php`,
  `routes/web.php`, `app/Http/Controllers/ProfileController.php`, profile view, `app/Models/User.php`
- Test: `tests/Feature/TelegramLinkTest.php`

**Interfaces:**
- Config: `services.telegram.token` (`TELEGRAM_BOT_TOKEN`), `.username`
  (`TELEGRAM_BOT_USERNAME`), `.required` (`TELEGRAM_REQUIRED`, default `true`; `phpunit.xml`
  sets `false` so the existing suite is unaffected; this file's tests set it `true`).
- `App\Services\Telegram`:
  - `linkUrl(string $code): string` → `https://t.me/{username}?start={code}`
  - `chatIdForCode(string $code): ?string` — calls `getUpdates`, caches every
    `/start <code>` it sees as `telegram-start:{code}` → chat id (10 min), confirms the offset,
    then returns the cached value for `$code`. Throws `App\Exceptions\TelegramUnavailable` on
    connection failure / non-2xx.
  - `send(User $user, string $text): bool` — `sendMessage`; on 403 clears
    `telegramChatID` and returns false; other failure → log + false.
- Link code: `Str::random(32)` (letters/digits), cached `telegram-link:{userID}` for 10 min.
- Routes (auth + active, **not** behind `setup`): `GET /setup/telegram`
  (`setup.telegram`), `POST /setup/telegram/check` (`setup.telegram.check`). Behind `setup`:
  `POST /profile/telegram/test` (`profile.telegram.test`).
- Middleware alias `setup` → `EnsureStudentIsSetUp`, added to the main student route group.
  Students only; admins pass. Check 1 (this task): `required` and `telegramChatID` null →
  redirect `setup.telegram`.
- Command: `sosmart:link-demo-telegram {chatID}` sets every student's `telegramChatID`
  (refuses unless `APP_ENV` is local/testing).

- [ ] **Step 1: Write tests** (`Http::fake` for `api.telegram.org`):
  - `test_unlinked_student_is_sent_to_connect_page` (GET `/browse` → `/setup/telegram`).
  - `test_admin_is_not_gated`.
  - `test_check_links_chat_and_sends_welcome` (fake getUpdates with `/start <code>`, chat 555
    → `telegramChatID` = `555`, a `sendMessage` request recorded, redirect `/browse`).
  - `test_check_without_start_shows_message` (empty updates → error "We haven't seen your
    Start yet. Open the bot, tap Start, then try again.").
  - `test_codes_of_other_students_are_kept_for_their_check`.
  - `test_telegram_down_shows_message` (connection exception → "Couldn't reach Telegram. Try
    again." nothing saved).
  - `test_blocked_bot_clears_chat_id` (sendMessage 403 → chat id null → next GET redirected).
  - `test_profile_test_message_is_sent`.
  - `test_link_demo_command_links_all_students`.
- [ ] **Step 2: Run** `php artisan test tests/Feature/TelegramLinkTest.php` → FAIL.
- [ ] **Step 3: Implement** migration (`telegramChatID` VARCHAR(32) NULL after `userEmail`,
  `down()` drops it), config, service, controller, middleware, routes, views (the Connect page
  in the existing auth visual style: step 1 "Open SoSmart bot" button with the link URL, step 2
  "I've pressed Start" button), Profile card ("Telegram connected" + "Send test message"),
  command. Welcome text: "SoSmart is connected. You'll get your order and request updates
  here." Test text: "Test message from SoSmart. Notifications are working."
- [ ] **Step 4: Run** the file → PASS; full suite → PASS.
- [ ] **Step 5: Live check** (needs the user's bot token in `.env`): link one account from a
  real phone, send the test message, report what arrived.

### Task 4: Buy / Sell / Both roles and switches

**Files:**
- Create: `database/migrations/2026_12_19_000002_add_active_flags_to_buyers_and_sellers.php`,
  `resources/views/setup/selling.blade.php`
- Modify: `app/Models/Student.php`, `Buyer.php`, `Seller.php`, `Item.php` (`scopeAvailable`),
  `UrgentRequest.php` (`scopeMatchingSeller`), `EnsureStudentIsSetUp.php`,
  `TelegramLinkController.php` (post-link redirect), `ProfileController.php`, profile view,
  `OrderController.php`, `UrgentRequestController.php`, `Seller/ItemController.php`
  (`sellerWithQr`), `partials/app-nav.blade.php`, `routes/web.php`, `DevelopmentSeeder.php` comment
- Test: `tests/Feature/SwitchRolesTest.php`

**Interfaces:**
- Columns: `buyers.buyerActive`, `sellers.sellerActive` BOOLEAN NOT NULL DEFAULT 1 (cast boolean,
  fillable).
- `Student`: `activeBuyer(): ?Buyer`, `activeSeller(): ?Seller` (row exists, active, and for
  seller `qrCodePath` not null), `stopBuyingBlockReason(): ?string`,
  `stopSellingBlockReason(): ?string`, `startBuying(): void`, `stopBuying(): void`,
  `startSelling(): void` (requires QR), `stopSelling(): void`. Stop rules: refuse if it would
  leave no active role ("You need to keep buying or selling on."), or open orders in that role
  (`Order::open()`), or for buying a `UrgentRequest::live()` request.
- `Item::scopeAvailable` also requires `seller.sellerActive = 1`; `Seller::scopeAvailable`
  also requires `sellerActive`; `scopeMatchingSeller` returns nothing when `! sellerActive`.
- Middleware check 2: student with no `activeBuyer()` and no `activeSeller()` → `setup.selling`.
- Routes: `GET /setup/selling` (`setup.selling`), `POST /setup/selling` (QR upload, same rules
  as `profile.qr`), `POST /setup/selling/buy-instead`; behind `setup`:
  `POST /profile/roles/buying`, `POST /profile/roles/selling` (toggle).
- After Telegram link: seller row with null QR → `setup.selling`, else `/browse`.
- Ordering and posting urgent requests require `activeBuyer()`; otherwise redirect to Profile
  with "Turn on buying in your profile to order." (no more silent `asBuyer()` creation there).
  Selling pages require `activeSeller()` except the order history list/detail (read-only).
- Nav shows buying links only with an active buyer and selling links only with an active seller.

- [ ] **Step 1: Write tests:** `test_sell_only_without_qr_is_sent_to_setup_after_login`,
  `test_uploading_qr_on_setup_finishes_selling_setup`, `test_buy_instead_creates_buyer`,
  `test_cannot_stop_selling_with_open_order`, `test_cannot_stop_buying_with_live_request`,
  `test_cannot_turn_off_last_role`, `test_stopping_selling_hides_items_and_urgent_work`,
  `test_starting_selling_again_brings_items_back`, `test_sell_only_student_cannot_order`,
  `test_start_buying_lets_seller_order`, `test_inactive_seller_can_still_view_past_orders`.
- [ ] **Step 2: Run** `php artisan test tests/Feature/SwitchRolesTest.php` → FAIL.
- [ ] **Step 3: Implement** as in Interfaces. Profile "Roles" card: two switches with the block
  reason shown when a switch can't change.
- [ ] **Step 4: Run** the file → PASS; full suite → PASS.

### Task 5: Context and final verification

- [ ] Update `SystemContext.md` (top note, §5 schema rows, flows, routes count, test evidence),
  `CLAUDE.md` snapshot line, demo notes (`sosmart:link-demo-telegram`).
- [ ] Run `php artisan migrate` on `sosmart`, `php artisan route:list --except-vendor | tail -1`,
  full suite; record the numbers.
- [ ] Report: tested scenarios and results, files changed, next move (phase 2: choose events).
