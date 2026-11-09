# SMEB Claude entry point

Read [SystemContext.md](SystemContext.md) completely before changing this project.

This is a quick orientation, not a second source of project rules. `SystemContext.md` owns the
working agreement, coding and UI style, finalised database design, flows, fixes, progress,
test evidence, and next work. Update its affected section in the same unit of work when
implementation changes. Preserve unrelated worktree changes.

## Current project snapshot

- CSP650 development: the supervisor-reviewed 30-use-case diagram (27 October 2026) is the use-case
  inventory; see `SystemContext.md` §9. The latest recorded full MySQL run passed 337 tests and
  1,717 assertions; 71 routes (`route:list --except-vendor`). These are documented results, not
  a claim that a later session reran them.
- The marketplace, buyer and seller flows and the custom Admin workspace are implemented. The
  in-app notification inbox and Update Offer were removed; seller listing Delete is a soft delete.
  New emergency broadcasts queue best-effort Web Push (set up on the Profile page) for eligible
  subscribed devices. Immediate background delivery on the test phone remains
  unverified; scheduled order-completion and broadcast-expiry jobs are not built.
- The next planned work is the Buyer 06 Confirm Order flow decision, continued prototype visual
  alignment, and the two scheduled jobs. See `SystemContext.md` §9 and §14 before starting.

## Coding and verification route

- Use the existing Laravel 13, Blade, plain CSS, and vanilla JavaScript approach. Keep the
  front end free of Tailwind, Alpine, Vite, and a JavaScript build step. Follow the stylesheet
  ownership and visual rules in `SystemContext.md` §3–4.
- Explain material choices in beginner-friendly terms with a one-sentence viva justification.
  Work incrementally and do not silently add scope beyond the approved proposal.
- For flow changes, add focused tests and run the complete MySQL-backed suite on
  `smeb_testing`; documentation-only edits do not require that suite. Report tested scenarios
  and actual results, changed files, and the recommended next move. See `SystemContext.md` §2–3.

## Diagrams and source priority

- [Use-case diagram](docs/use-case-diagram.html): the 19-use-case inventory, actors,
  include/extend relationships, and traceability.
- [Data model](docs/data-model.html): reconciled domain/design class diagrams, ERD, and
  dictionary for 13 included tables. It intentionally excludes push subscriptions
  and Laravel infrastructure.
- [Complete relationship ERD](docs/relationship-erd.html): 13 domain tables plus
  `push_subscriptions`, each shown once, with verb-labelled relationships and cardinalities.
- [Web prototype](docs/web-prototype.html): visual direction only; a screen mock-up does not
  approve a new flow. For schema and behavior, current migrations and code take priority;
  `SystemContext.md` explains agreed intent and progress. Older design notes are historical.
