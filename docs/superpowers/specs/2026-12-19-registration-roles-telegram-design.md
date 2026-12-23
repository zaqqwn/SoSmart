# Registration, roles and Telegram notifications — design

Date: 19 December 2026. Status: approved by the user 19 December 2026.

## Why

The supervisor and lecturer approved the system except three points:

1. **Notifications.** Without them a buyer forgets an order or a seller misses one. Email is
   often silenced by phones, so the system uses a **Telegram bot** (one-way, like OTP bots).
   Linking Telegram is **required**, because guaranteed delivery is the answer to the problem
   statement.
2. **Registration asks for matric and email**, but the email is always
   `<matric>@student.uitm.edu.my`. Ask for the matric only.
3. **A student must register as a buyer before becoming a seller.** The lecturer asked what
   happens to a student who only wants to sell. Roles become a choice the student can change.

## Goals

- Every student account is linked to Telegram before it can use the marketplace.
- Registration asks for name, matric number, password and role (Buy / Sell / Both).
- A student is always a buyer, a seller or both (overlapping, complete), and can change roles
  later without losing history.

## Non-goals (this round)

- Which events send Telegram messages (phase 2, decided after linking works).
- Scheduled reminders (need the scheduler, still unbuilt).
- Report, use cases and diagrams (phase 3).
- Two-way chat with the bot. It only sends.

## Approaches considered

**Telegram vs WhatsApp vs email.** WhatsApp's official API needs Meta business verification,
approved templates and per-message fees; unofficial libraries risk bans. Email is silenced by
battery savers. Telegram bots are free (BotFather) and students already use Telegram daily.
*Chosen: Telegram.*

**When to link Telegram.** Inside the registration form (student leaves the form halfway) /
replacing email OTP (email still proves UiTM membership) / **a required step after OTP**.
*Chosen: step after OTP.*

**Seller-only students.** Keep everyone a buyer and say buying is optional (doesn't answer the
lecturer) / **choose Buy, Sell or Both, switchable later**. *Chosen: choose and switch.*

## Design

### 1. Matric-only registration

- Form fields: `userName`, `matricNo`, `userPass` + confirmation, role choice.
- The email field is removed. `userEmail` is still stored: `<matricNo>@student.uitm.edu.my`.
  The OTP goes there.
- Login asks for the **ID only** (user's decision): students type their matric number
  (`students.matricNo`), admins type their staff ID (`admins.staffID`, e.g. `STAFF001`). The
  email is never typed at login.
- Seed accounts keep their name emails; the seeder report prints name + matric/staff ID so the
  presenter knows which ID belongs to whom.

### 2. Required Telegram link

- `.env`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME` (bot created by the user in BotFather).
- New column `users.telegramChatID` (nullable, **not** unique, so one phone can link several demo
  accounts).
- **Connect Telegram page** (after OTP, and at login for any student not linked):
  1. The button opens `t.me/<bot>?start=<one-time code>`. The code is kept in cache for 10 min.
  2. The student taps **Start** in Telegram, returns, and taps **"I've pressed Start"**.
  3. The system calls Telegram `getUpdates`, finds the code, saves the chat ID and sends
     "SoSmart connected". No webhook or public URL is needed, so it works on Laragon.
- **Gate:** a middleware sends any student without `telegramChatID` to the Connect page.
  Admins skip it.
- **Profile:** shows "Telegram connected" with **Send test message**.
- **Blocked bot:** if Telegram answers 403 when sending, `telegramChatID` is cleared and the
  gate sends the student back to Connect on the next visit.
- Telegram down while linking: "Couldn't reach Telegram, try again". Nothing is saved.

### 3. Roles: Buy / Sell / Both

- New columns `buyers.buyerActive` and `sellers.sellerActive` (boolean, default true).
- Registration creates `users` + `students`, plus `buyers` if Buy or Both.
- Sell or Both: after Telegram, a **Set up selling** step asks for the DuitNow QR (creates the
  `sellers` row). Rule used by the gate: a student with no active role must finish this step
  (or switch to buying), so a half-finished sign-up is caught even after logout.
- **Profile switches** "Buying" and "Selling":
  - At least one must stay on.
  - It can't be turned off while that role has unfinished orders (pending, accepted,
    in progress, delivered) or, for buying, an open urgent request.
  - Selling off: items hidden from Home/Browse/search and can't be ordered, no Available work,
    Selling nav hidden. Turning it back on brings the QR and items back.
  - Buying off: ordering, urgent requests and the My Orders nav are hidden.
  - Turning a role on for the first time: Selling means upload QR (existing UC06); Buying means
    "Start buying" (creates the `buyers` row).
  - History stays readable: past orders, receipts and reviews are kept and still viewable;
    only new actions are blocked.

### Order of work

1. Matric-only registration and login.
2. Telegram link, gate, test message (phase 1 of notifications).
3. Roles: registration choice, switches, gates.
4. Phase 2: choose notification events and send them.
5. Phase 3: report, use cases, SSDs, ADs, ERD.

Each step: focused tests, full MySQL suite on `sosmart_testing`, `SystemContext.md` updated,
nothing committed.

## Calls made by Claude (check these)

- Admins log in with their staff ID (they have no matric).
- Link codes live in cache, not a new table.
- Factories give test users a fake `telegramChatID` so the existing tests still pass the gate.
- Demo: a command `sosmart:link-demo-telegram <chatID>` links all seeded accounts to the
  presenter's own Telegram, so the gate doesn't block the demo.
- A student who turns off a role can still view that role's past orders (read-only).
