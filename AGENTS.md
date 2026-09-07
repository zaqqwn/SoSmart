# Student Marketplace with Emergency Broadcast System

Final Year Project (FYP), UiTM — CSP600 (proposal, done) → **CSP650 (development, current)**.
A web-based peer-to-peer campus marketplace for UiTM students: they list services and goods,
order from each other, pay by DuitNow QR with uploaded proof, review each other, and — the
flagship feature — broadcast urgent requests to all available sellers at once.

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

---

## 2. Tech stack

- **Laravel 13** (MVC), PHP 8.3, **MySQL**
  *Proposal specified Laravel 11; upgraded during implementation because Laravel 11 had passed
  its end-of-security-support window. Flagged to supervisor. Verify dates at laravel.com/docs/releases
  before citing in the report.*
- **Blade** templates + **Alpine.js** (no SPA framework)
- **Filament** for the admin panel
- **Laragon** local environment, **phpMyAdmin** for the database (http://localhost/phpmyadmin)
- **PHPUnit** for testing
- Web push via `minishlink/web-push`

---

## 3. Locked data model — 9 tables

The schema is **finalised**. Do not restructure it without telling me why.
The class diagram shows 12 classes; four of them (`User`, `Buyer`, `Seller`, `Admin`) map to
the single `users` table via **single-table inheritance**, with `role` as the discriminator.

| Table | Key columns |
|---|---|
| `users` | id PK · name · email UK · password · role(student,admin) · account_status(unverified,verified,suspended) · email_verified_at · **qr_code_path, is_available** (seller, nullable) · **default_delivery_location, delivery_notes** (buyer, nullable) · **staff_id, admin_level** (admin, nullable) |
| `categories` | id PK · name · slug UK · icon · **type(service,product)** |
| `listings` | id PK · user_id FK→users · category_id FK→categories · title · description · price · price_unit · image_path · availability_status(available,unavailable) |
| `orders` | id PK · buyer_id FK→users · **listing_id FK NULLABLE** · **broadcast_id FK NULLABLE** · quantity · agreed_price · notes · status(pending,accepted,in_progress,completed,cancelled) · order_date |
| `payments` | id PK · **order_id FK UNIQUE** · receipt_path · amount · status(pending,verified,rejected) · verified_at |
| `reviews` | id PK · **order_id FK UNIQUE** · buyer_id FK→users · seller_id FK→users · rating(1-5) · review_text · review_date |
| `broadcasts` | id PK · buyer_id FK→users · category_id FK→categories · description · compensation · status(active,closed,expired) · expires_at |
| `broadcast_responses` | id PK · broadcast_id FK · seller_id FK→users · message · proposed_price · status(pending,accepted,declined) · **UNIQUE(broadcast_id, seller_id)** |
| `notifications` | Laravel default (uuid PK, type, notifiable_*, data JSON, read_at) |

### Constraints that are not obvious — do not drop these

1. **`orders`: `listing_id` XOR `broadcast_id`.** A normal order comes from a listing; a
   broadcast-derived order has no listing. Exactly one is set, never both, never neither.
   `CHECK ((listing_id IS NULL) <> (broadcast_id IS NULL))`
2. **`reviews.order_id` UNIQUE** — one review per order. This is what stops rating inflation.
3. **`payments.order_id` UNIQUE** — makes Order→Payment a true 1:1.
4. **`broadcast_responses` UNIQUE(broadcast_id, seller_id)** — one offer per seller per request.

### Delete behaviour encodes the UML relationship
- **CASCADE** = composition: `payments`, `reviews`, `broadcast_responses` die with their parent.
- **RESTRICT** = aggregation: deleting a `category` must not destroy its `listings`.

### Derived, never stored
- **Seller rating** = average of `reviews` where `seller_id` = that user. There is deliberately
  no `rating` column on `users` — it would drift when a review is edited or removed.
- **Accepted broadcast seller** = the `broadcast_responses` row with `status='accepted'`.
  There is deliberately no `accepted_by` column on `broadcasts`.

---

## 4. Design decisions and their viva answers

| Decision | Why (say this to an examiner) |
|---|---|
| **No shopping cart** | A cart exists to consolidate payment across sellers. Payment here is direct peer-to-peer DuitNow QR with no escrow, so it cannot be consolidated — each seller must be paid individually regardless. A cart would add schema and UI complexity without its defining benefit. Carousell, a peer-to-peer goods marketplace, omits a cart for the same structural reason. |
| **Products and services in one `listings` table** | The ordering flow is identical. The only difference is real-world: the seller performs a task or hands over an item. The database cannot and need not distinguish them. `categories.type` records which is which. |
| **No stock/inventory table** | `availability_status` is toggled manually by the seller. That covers both a one-off item and a repeatable service. |
| **Single-table inheritance for users** | Subclasses share nearly all attributes and differ mainly in behaviour. Separate tables would force a join on every authentication query to fetch columns that are null in most rows anyway. Nullable subclass columns are the accepted cost. |
| **`{overlapping}` specialization** | One student is both Buyer and Seller simultaneously — the subsets intersect by design, so the specialization is overlapping, not disjoint. |
| **Web push is best-effort** | Android battery optimisation (confirmed on MIUI/HyperOS) can silently drop background push. The `notifications` table is the guaranteed delivery layer; push is a bonus channel. **This is a documented known limitation, not an unsolved bug — do not re-litigate it.** |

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

---

## 6. Build order (dependency-aware)

1. Auth + student email domain restriction + **OTP verification** (OTP held in Laravel cache, not a table)
2. `categories` seeder → **listings** CRUD
3. **Orders** — placement and the status lifecycle
4. **Payments** — QR display, proof upload, seller verification
5. **Reviews** (requires completed orders)
6. **Notifications** (database first, push second)
7. **Emergency broadcasts** + responses + conversion to order
8. **Admin panel** (Filament)

---

## 7. Design reference

`docs/` contains the approved UI and model documents. Open them in a browser:

- `docs/web-prototype.html` — all 26 screens, desktop web, with real seed data
- `docs/data-model.html` — class diagram, ERD, full data dictionary, migration checklist
- `docs/use-case-diagram.html` — use case diagram, actor matrix, traceability
- `docs/lofi-prototype.html` — earlier mobile wireframes (deferred, kept for later responsive work)
- `docs/stack-explained.md` — plain-language explanation of Laravel, Blade, Tailwind, Eloquent, migrations

**UI direction:** forest green `#0d631b`, amber gold `#fcab28`, cream `#fcf9f2`, Inter typeface.
The Emergency Broadcast screens use stronger amber to stand apart from the rest of the app.
Desktop web first for all roles; responsive comes later.

---

## 8. Do not

- Do not add features outside the submitted proposal without flagging for supervisor approval.
- Do not add a cart, escrow, in-app chat, or automatic stock decrementing.
- Do not store a `rating` column on users, or `accepted_by` on broadcasts.
- Do not generate large finished features silently. Explain, then build with me.
