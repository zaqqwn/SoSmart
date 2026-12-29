# SoSmart Claude entry point

Read [SystemContext.md](SystemContext.md) completely before changing this project.

This is a quick orientation, not a second source of project rules. `SystemContext.md` owns the
working agreement, coding and UI style, finalised database design, flows, fixes, progress,
test evidence, and next work. Update its affected section in the same unit of work when
implementation changes. Preserve unrelated worktree changes.

## Current project snapshot

- Renamed on 12 November 2026: **SoSmart — Student Marketplace with Urgent Request System**
  (was SMEB/SMEBS, Student Marketplace with Emergency Broadcast System). The feature is the
  Urgent Request; see `SystemContext.md` (top and §12) for what was renamed and what kept
  its historical name.
- ERD names adopted on 14 December 2026: listings are **items** (`items`, `item_options`,
  model `Item`, `/items/...`, "item" on screen) and every column uses the ERD's camelCase name
  (`userID`, `userEmail`, `userPass`, `itemTitle`, `orderStatus`, `urgentReqID`, ...). Form
  fields match the columns. See `SystemContext.md` (top and §5) before writing any query.

- Supervisor review changes (19 December 2026): registration asks for the matric only (email is
  `<matric>@student.uitm.edu.my`), login is by matric / staff ID, students choose Buy / Sell / Both
  and can switch on Profile, and every student must link the SoSmart **Telegram** bot
  (`/setup/telegram`) before using the marketplace. Eleven order/request events send a Telegram
  alert (`App\Services\TelegramAlerts`); timed reminders are not built. See the top of `SystemContext.md` and the spec/plan in `docs/superpowers/`.
- CSP650 development: the use-case inventory is 35 use cases (UC01–UC35, with Manage split into
  UC18a–d and UC29a–d), one activity each; UC34 Connect Telegram and UC35 Update Buying and Selling Role were added on 23 December 2026; see `SystemContext.md` §9. The latest recorded full MySQL run (25 December 2026): 417 tests,
  all passing; 75 routes (`route:list --except-vendor`). These are documented results, not a
  claim that a later session reran them.
- The marketplace, buyer and seller flows and the custom Admin workspace are implemented. The
  in-app notification inbox and urgent request offers were removed: a buyer posts a request with a
  price, the first matching seller accepts it, and the order is created. Seller item Delete is
  a soft delete.
  Phone notifications (Web Push) were removed on 15 December 2026; sellers see new requests in
  Available work. An urgent request has one status everywhere (Active, Accepted, Cancelled, Expired; `App\Enums\UrgentRequestStatus`,
  words in `GLOSSARY.md`) and expires by its deadline, so no scheduled job exists or is planned. Automatic order
  completion was dropped on 23 December 2026.
- Before a demo: link your phone once, then `php artisan sosmart:link-demo-telegram --from=<matric>`.
  `php artisan sosmart:reset-demo` reseeds the marketplace (18 Melaka-flavoured items, 17 on Home; 14 completed
  orders) and `php artisan sosmart:free-account <matric>` frees an email for a live registration.
  Upload files for the demo are in `samples/`.
- The next planned work is the report's abstract and last Gantt weeks, then continued prototype visual
  alignment. The prototype's Buyer 06 Confirm Order page was dropped on 25 December 2026. See
  `SystemContext.md` §9 and §14 before starting.

## Coding and verification route

- Use the existing Laravel 13, Blade, plain CSS, and vanilla JavaScript approach. Keep the
  front end free of Tailwind, Alpine, Vite, and a JavaScript build step, except the landing
  flythrough's single Vite bundle (`resources/js/flythrough/`, see `SystemContext.md` §3). Follow the stylesheet
  ownership and visual rules in `SystemContext.md` §3–4.
- Explain material choices in beginner-friendly terms with a one-sentence viva justification.
  Work incrementally and do not silently add scope beyond the approved proposal.
- For flow changes, add focused tests and run the complete MySQL-backed suite on
  `sosmart_testing`; documentation-only edits do not require that suite. Report tested scenarios
  and actual results, changed files, and the recommended next move. See `SystemContext.md` §2–3.

## Diagrams and source priority

- [Use-case diagram](docs/use-case-diagram.html): an older use-case inventory (historical), actors,
  include/extend relationships, and traceability.
- [Data model](docs/data-model.html): reconciled domain/design class diagrams, ERD, and
  dictionary for 12 included tables. It intentionally excludes push subscriptions
  and Laravel infrastructure.
- [Complete relationship ERD](docs/relationship-erd.html): 12 domain tables plus
  `push_subscriptions`, each shown once, with verb-labelled relationships and cardinalities.
- [Web prototype](docs/web-prototype.html): visual direction only; a screen mock-up does not
  approve a new flow. For schema and behavior, current migrations and code take priority;
  `SystemContext.md` explains agreed intent and progress. Older design notes are historical.

## Agent skills

### Issue tracker

Issues and specs live as local markdown files under `.scratch/<feature>/`. See `docs/agents/issue-tracker.md`.

### Triage labels

The five default labels (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`), recorded as a `Status:` line in each issue file. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repo root, created lazily. See `docs/agents/domain.md`.
