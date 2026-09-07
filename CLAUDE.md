# Student Marketplace with Emergency Broadcast System (SMEB)

Final Year Project, UiTM — CSP600 (proposal, done) → **CSP650 (development, current)**.
A web-based peer-to-peer campus marketplace for UiTM students: they list services and goods,
order from each other, pay by DuitNow QR with uploaded proof, review each other, and — the
flagship feature — broadcast urgent requests to all available sellers at once.

**Current progress lives in [PROGRESS.md](PROGRESS.md).** Read it before starting work.

---

## 1. How to work with me on this project

**Read this section before writing any code.**

I am a **beginner developer**, and this is graded partly by an **oral viva** where I must
explain and defend every implementation decision unaided. That makes the following rules
non-negotiable:

- **Explain before and while generating.** Do not silently produce large finished chunks of
  code for me to paste. Teach, show trade-offs, and let me understand every material decision.
- **Build incrementally.** One feature, one migration, one controller at a time. Stop and
  check I follow before moving on.
- **Be direct and honest.** If a design of mine is wrong or weak, say so plainly with the
  reason. Do not hedge and do not flatter. I would rather be corrected now than at the viva.
- **Every decision needs a defensible rationale**, not just working code. When you propose
  something, give me the one-sentence justification I would say to an examiner.
- **Check scope before adding features.** The proposal is already submitted. Anything not in
  it (AI matching, vision APIs, chat, escrow) needs supervisor approval first — flag it,
  do not build it.
- **Report in a fixed shape** after every unit of work: (1) what input you tested and what
  came back, with real output, (2) which files you created or edited, (3) what the next move
  is. Never claim something works without showing the evidence.

---

## 2. Tech stack — as actually built

- **Laravel 13.26.1**, **PHP 8.3.30**, **MySQL 8.4.3**, **Laragon** on Windows
  *Proposal specified Laravel 11; upgraded during implementation because Laravel 11 had passed
  its end-of-security-support window. Flagged to supervisor.*
- **Blade** templates, **plain CSS** in `public/css/`, **vanilla JavaScript** in `public/js/`
- **No build step.** Tailwind, Alpine.js, Vite and `package.json` were removed in favour of a
  style matching my Java servlet / JSP / jQuery background. **Do not reintroduce them.**
- **Filament** for the admin panel (not yet installed)
- **PHPUnit** against a real MySQL database (`smeb_testing`) — the schema uses MySQL-only
  features, so SQLite in-memory will not work
- Web push via `minishlink/web-push` (not yet installed)
- PHP is not on PATH. Use `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`

### House style

- Plain CSS with `:root` variables and semantic class names — no utility classes
- Vanilla `addEventListener`, no framework, no bundler
- Validation written inline in the controller with `$request->validate()`, not Form Requests
- `// --- SECTION ---` comments to break up long files
- Blade partials in `resources/views/partials/` are the `<jsp:include>` equivalent
- Colours: forest green `#0d631b`, amber gold `#fcab28`, cream `#fcf9f2`, Inter typeface.
  Emergency Broadcast screens use stronger amber to stand apart.

### Stylesheet layering — respect this

| File | Loaded by | Holds |
|---|---|---|
| `main.css` | both layouts | reset, colour variables, wrappers, buttons, form controls |
| `header.css` | both layouts | the top bar, nav links, user box |
| `components.css` | **app layout only** | page headings, filter tabs, empty states, `.detail-grid`, sidebar panels, pagination, `.status-badge` shape |
| `app-nav.css` | app layout only | `.header-left`, flash message |
| `auth.css`, `home.css`, `listings.css`, `orders.css`, `profile.css`, `selling.css` | one screen each | only what is unique to that screen |

If two screens need the same rule, it moves up to `components.css` (app) or `main.css` (both).
Never load another screen's stylesheet to borrow from it.

`.wrapper-wide` (1400px) is the header and footer. `.wrapper` (1000px) is page content.
`.wrapper-medium` (720px) is form pages. They are deliberately separate.

---

## 3. Data model — 13 domain tables, Class Table Inheritance

**Verified against the live database.** The class diagram's `User`, `Student`, `Buyer`,
`Seller` and `Admin` are **separate tables**, not a single table with a discriminator.

```
users ──┬── students ──┬── buyers
        │              └── sellers      {overlapping}
        └── admins                      {disjoint from students}
```

Every subclass row **shares its parent's primary key** — `users.id` = `students.student_id`
= `buyers.buyer_id` = `sellers.seller_id`. That is why `$listing->seller_id === $user->id`
needs no join.

**There are no Eloquent `created_at` / `updated_at` columns on any domain table.**
Every model sets `public $timestamps = false`. Only `notifications` keeps them, because it is
Laravel's own table. Timestamps that matter are explicit: `order_date`, `delivered_at`,
`verified_at`, `review_date`, `expires_at`, `email_verified_at`.

| Table | Columns |
|---|---|
| `users` | id PK · name · email UK · email_verified_at · password · role(student,admin)=student · account_status(unverified,verified,suspended)=unverified · remember_token |
| `students` | student_id PK/FK→users CASCADE · matric_no VARCHAR(15) UK |
| `buyers` | buyer_id PK/FK→students CASCADE · default_delivery_location · delivery_notes |
| `sellers` | seller_id PK/FK→students CASCADE · qr_code_path · is_available=1 |
| `admins` | admin_id PK/FK→users CASCADE · staff_id VARCHAR(50) UK |
| `categories` | id PK · name(100) · slug(100) UK · icon(50) · type(service,product)=service |
| `listings` | id PK · seller_id FK→sellers CASCADE · category_id FK→categories RESTRICT · title(150) · description · price DECIMAL(8,2) · price_unit(30) · image_path · availability_status(available,unavailable)=available |
| `broadcasts` | id PK · buyer_id FK→buyers CASCADE · category_id FK→categories RESTRICT · description NULL · compensation NULL · status(active,closed,expired)=active · expires_at DEFAULT (NOW() + INTERVAL 5 MINUTE) |
| `orders` | id PK · buyer_id FK→buyers RESTRICT · seller_id FK→sellers RESTRICT · listing_id FK NULL RESTRICT · broadcast_id FK NULL RESTRICT · quantity=1 · agreed_price DECIMAL(8,2) · notes · status(pending,accepted,in_progress,delivered,completed,cancelled)=pending · order_date DEFAULT NOW() · delivered_at NULL |
| `payments` | id PK · order_id FK **UK** CASCADE · receipt_path NOT NULL · status(pending,verified,rejected)=pending · verified_at NULL — **no amount column** |
| `reviews` | id PK · order_id FK **UK** CASCADE · rating TINYINT · review_text NULL · review_date DEFAULT NOW() |
| `broadcast_responses` | id PK · broadcast_id FK CASCADE · seller_id FK→sellers CASCADE · message NULL · proposed_price NOT NULL · status(pending,accepted,declined)=pending · accepted_marker (generated) |
| `notifications` | Laravel default — uuid PK, type, notifiable_*, data, read_at, **timestamps kept** |

Plus Laravel infrastructure: `cache`, `jobs`, `password_reset_tokens`, `sessions`.

### Database-enforced rules — do not drop these

1. **`orders`: `listing_id` XOR `broadcast_id`.**
   `CHECK ((listing_id IS NULL) <> (broadcast_id IS NULL))` — exactly one source, never both,
   never neither.
2. **`reviews.rating` 1–5.** `CHECK (rating BETWEEN 1 AND 5)`.
3. **`reviews.order_id` UNIQUE** — one review per order. This is what stops rating inflation.
4. **`payments.order_id` UNIQUE** — makes Order→Payment a true 1:1.
5. **`broadcast_responses` UNIQUE(broadcast_id, seller_id)** — one offer per seller per request.
6. **`broadcast_responses` UNIQUE(broadcast_id, accepted_marker)** — at most one *accepted*
   response per broadcast. `accepted_marker` is a generated column,
   `IF(status = 'accepted', 1, NULL)`, exploiting the fact that UNIQUE permits many NULLs.

### Delete behaviour encodes the UML relationship
- **CASCADE** = composition: `payments`, `reviews`, `broadcast_responses`, and the subclass
  rows, die with their parent.
- **RESTRICT** = aggregation: deleting a `category` must not destroy its `listings`, and an
  `order` must keep pointing at what was bought.

### Derived, never stored
- **Seller rating** = `Seller::averageRating()`, the average of reviews reached through
  orders. There is deliberately no `rating` column — it would drift when a review changes.
- **Accepted broadcast seller** = the `broadcast_responses` row with `status='accepted'`.
  No `accepted_by` column on `broadcasts`.
- **Order total** = `Order::total()`, `bcmul(agreed_price, quantity)`. No stored total, and
  **no `payments.amount`** — the buyer uploads a receipt, they never type an amount, because
  a typed figure invites both typos and fraud.

---

## 4. Design decisions and their viva answers

| Decision | Why (say this to an examiner) |
|---|---|
| **Class Table Inheritance, not single-table** | Each subclass gets its own table, so subclass columns can be NOT NULL and the structure itself forbids nonsense — an admin has no `students` row, so an admin cannot own a listing. A single nullable-column table could not enforce that. |
| **`{overlapping}` Buyer/Seller** | One student is routinely both at once, so the subsets intersect by design. Each role row is created when the student **first acts in that role**: `Student::asBuyer()` on placing an order, `Student::asSeller()` on uploading a DuitNow QR. |
| **Admin is disjoint from Student** | Admins hang off `users` directly, never off `students`, so they can never be a buyer or seller. |
| **DuitNow QR is a precondition of listing** | You cannot advertise a service you have no way to be paid for. The QR is collected in UC04, which is also where uploading it creates the `sellers` row. |
| **`sellers.is_available` is broadcast-only** | It governs emergency-broadcast targeting alone. A student can keep selling normally while opting out of urgent requests — they are in class, not off campus. To stop selling entirely they pause individual listings. |
| **No shopping cart** | A cart consolidates payment across sellers. Payment here is direct peer-to-peer DuitNow QR with no escrow, so it cannot be consolidated. Carousell omits a cart for the same structural reason. |
| **Products and services in one `listings` table** | The ordering flow is identical; only the real-world act differs. `categories.type` records which is which. |
| **No stock table** | `availability_status` is toggled by the seller, covering both a one-off item and a repeatable service. |
| **Payment verified before work starts** | `Payment::verify()` calls `Order::startWork()` in the same transaction. Sellers begin the moment money lands and would forget to press a button — and it stops a buyer cancelling after the seller has already started. |
| **Auto-complete after 60 minutes** | A silent buyer cannot hold a seller's finished work open forever. `Order::AUTO_COMPLETE_AFTER_MINUTES`. |
| **Web push is best-effort** | Android battery optimisation (confirmed on MIUI/HyperOS) can silently drop background push. The `notifications` table is the guaranteed delivery layer. **A documented known limitation, not an unsolved bug — do not re-litigate it.** |

### Security patterns used throughout — keep applying them

- **Load through the owner's relation, never fetch-then-check.**
  `$buyer->orders()->findOrFail($id)`, `$seller->listings()->findOrFail($id)`. Another
  student's row is simply not found, and it 404s rather than 403s — a 403 would confirm the
  row exists.
- **Prices and owners never come from the request.** `Order::fromListing()` reads
  `agreed_price` and `seller_id` from the listing; `$fillable` allows only `quantity` and
  `notes`.
- **Uploads** use `$file->store('dir', 'public')`, which generates the filename and ignores
  the browser's. Validate with the `image` rule (checks contents, not extension), cap size,
  delete the old file when replacing.
- **Check the rule twice**: hide the button in the view *and* enforce it in the controller.
  The seller may change the order while the buyer's page sits open.
- **`EnsureAccountIsActive` middleware** re-reads `account_status` on every request, so a
  suspension takes effect on the next click rather than the next login.

---

## 5. Use cases — 19, consolidated

**Account & Access** — UC01 Register Account (**«include»** UC02 Verify Email OTP) ·
UC02 Verify Email OTP · UC03 Log In · UC04 Manage Profile · UC05 View Notifications

**Buyer** — UC06 Browse & Search Listings · UC07 Place Order · UC08 Make Payment ·
UC09 Track Order *(Cancel Order is an alternate flow here, not its own use case)* ·
UC10 Leave Review (**«extend»** UC09)

**Seller** — UC11 Manage Listing *(create/edit/delete/toggle)* ·
UC12 Manage Incoming Order *(accept/decline/progress/complete)* · UC13 Verify Payment

**Emergency Broadcast (flagship)** — UC14 Post Emergency Broadcast ·
UC15 Respond to Broadcast · UC16 Accept Broadcast Response (**«include»** UC07)

**Admin** — UC17 Manage User Accounts · UC18 Moderate Marketplace Content ·
UC19 Monitor Transactions

Rule to remember: **«include» = always happens. «extend» = sometimes happens.**

*Becoming a seller is deliberately **not** a use case. Use cases describe user goals, and
nobody's goal is "become a seller" — their goal is to sell something (UC11) or to be payable
(UC04). The role row is a side effect of achieving those.*

---

## 6. Reference documents

`docs/` contains the CSP600 brainstorming material. **It is not a specification** — it predates
implementation and diverges from what was built. Do not treat divergence as a defect, and do
not "fix" the code to match it. Where they disagree, this file and the migrations win.

- `docs/web-prototype.html` — 26 screens with seed data
- `docs/data-model.html` — early class diagram and ERD
- `docs/use-case-diagram.html` — use case diagram and traceability (still accurate)
- `docs/lofi-prototype.html` — mobile wireframes, deferred
- `docs/stack-explained.md` — written when Tailwind was still in use; that part is stale
- `docs/schema-reference.html` — published at
  https://claude.ai/code/artifact/24c76567-11ae-4341-9184-5f5237f33d04

---

## 7. Do not

- Do not add features outside the submitted proposal without flagging for supervisor approval.
- Do not add a cart, escrow, in-app chat, or automatic stock decrementing.
- Do not store a `rating` column, an `accepted_by` column, or a `payments.amount` column.
- Do not reintroduce Tailwind, Alpine, Vite or any JavaScript build step.
- Do not add Eloquent timestamps to domain tables.
- Do not generate large finished features silently. Explain, then build with me.
