# SoSmart design brief

Written 11 November 2026 from the developer's answers. Every visual decision in the
UI/UX enhancement is checked against this page.

## 1. Who and where

UiTM Jasin students, on their **phone**: glancing at it in class, scrolling in bed or in
their room at night, or on the way somewhere.

What that means for the design:

- **Phone first.** Design the 390px screen first, then widen it for desktop.
- **Readable at a glance.** The next action and the status are visible without reading.
- **One thumb.** The main action sits where a thumb reaches, near the bottom of the screen.
- **Quiet in class, gentle at night.** No flashing, nothing harsh. A dark mode is worth
  considering for the in-bed case.

## 2. Personality

| Word | What it means here | What it does not mean |
|---|---|---|
| **Calm** | The normal state of every screen: generous space, soft colours, one clear action per screen, short plain sentences | Empty, grey or boring |
| **Urgent** | Reserved for the Urgent Request only: a strong colour, the live countdown, motion | Red alerts everywhere; urgency anywhere else |
| **Wholesome** | Warm and friendly, students helping students: rounded friendly type, human wording, real people's names and faces/initials | Childish, cartoonish or cute for its own sake |

**The core idea:** the app is calm, and the urgent request is the only loud thing. If everything
is loud, the urgent request stops standing out.

## 3. The one memorable thing

The **Urgent Request**. It should feel like a different moment from the rest of the app:
the five-minute countdown is the hero of its screen, offers arrive visibly, and it is the
only place that uses the urgent colour and motion.

## 4. References and what to borrow

| Reference | Borrow | Do not borrow |
|---|---|---|
| ZUS Coffee app | Fun but formal; simple, direct steps; one confident brand colour; the next action always obvious | Its blue, its coffee-specific layout |
| Crumbl Cookies website | The product is the hero (big imagery); bold, rounded, friendly headings; lots of white space with one strong accent | Its pink, its full-page marketing scroll |

## 5. Guardrails

- **Not busy:** one main action per screen, no more than one accent colour per screen, and
  no decorative clutter.
- **Not plain:** a distinctive heading typeface, real imagery, and a signature treatment
  for the urgent request.

## 6. Moodboard findings (`docs/moodboard/`)

| Image | What the developer liked | Where it applies in SoSmart |
|---|---|---|
| Crumbl add to cart | A picture of what you are choosing; rows of small image + name + control; one heavy, friendly heading; one solid button with the price on it | Listing detail and Place Order |
| ZUS listing | Category rail down the left side, even on a phone; products as large images on plain white with almost no text; bottom tab bar | Home feed and main navigation |
| ZUS gift card | A special feature that feels different from the rest; one page, very few inputs, quick-pick chips, one button fixed at the bottom | Create Urgent Request |
| Parcel tracking (and Grab "finding driver") | One big status word, a progress bar, then the history | Order page; the live urgent request screen |

Dislikes, which become rules:

- **Too much text in one place.** One line per element at most. Remove hints and
  descriptions that only repeat what the label or button already says.
- **Inconsistency across pages.** One set of components (button, card, row, chip, status),
  used the same way on every screen.

Not collected yet: photos from campus. These are optional for choosing a direction, but real
listing photos will matter later because the product image is meant to be the hero.

## 7. Chosen direction: C "Manis" (11 November 2026)

Chosen from `docs/design-directions.html`. Warm and friendly, closest to Crumbl: heavy rounded
headings, big picture panels, one purple and one peach, pink-red reserved for the urgent request.

### Tokens (the new `:root` in `main.css`)

| Token | Value | Job |
|---|---|---|
| `--pri` | `#4b2a86` | buttons, active tab, links, prices |
| `--pri-ink` | `#ffffff` | text on `--pri` |
| `--tint` | `#f1ebfb` | search box, light purple panels |
| `--warm` | `#ffe3d1` | picture panels, "your move" panel, avatars |
| `--bg` | `#f6f2fc` | page: a soft lilac (was `#ffffff` until 19 Nov 2026, which read as too plain) |
| `--card` | `#ffffff` | cards, header, inputs: white, lifted off the page by `--shadow-card` |
| `--base` | `#efe8fa` | footer, a slightly deeper lilac under the page |
| `--ink` | `#24143f` | text |
| `--soft` | `#73668c` | secondary text |
| `--line` | `#ece6f5` | borders |
| `--urgent` | `#e8274b` | Urgent Request only: button, header, raised tab, countdown |
| `--urgent-ink` | `#ffffff` | text on `--urgent` |
| `--urgent-tint` | `#ffe9ed` | selected category tile, selected offer chip |
| `--ok` | `#1f8a5b` | success message only |
| `--r` | `26px` | card and panel radius; buttons and chips are full pills |

Type: **Baloo 2** (600, 800) for headings, **Figtree** (400, 600, 700) for everything else.
Heading sizes: page 30px, section 20px, phone-first, scaled up a little on desktop.

### Components (one set, used the same way on every page)

- **Button:** full-width pill, label left and value right ("Pay now … RM4.00"); primary purple,
  urgent pink-red, secondary outlined.
- **Picture panel:** peach square with the photo, or the category icon when there is no photo.
- **Row:** picture (58px) + two lines of text + value on the right.
- **Chip:** pill; selected is purple (or pink-red inside an urgent request form).
- **Status:** one big heading word plus a 5-segment progress bar; never a badge grid.
- **Bottom tab bar** on phones (Home, Orders, Urgent request raised in the middle, Selling,
  Profile); the existing top bar stays on desktop.

### Two things that go slightly beyond restyling

- "Your offer" quick-pick chips (RM3 / RM5 / RM10 / Other) fill the existing optional
  compensation field; no new data.
- Listings without a photo show the category icon on a peach panel.

## 8. Must keep

- Every feature and flow works exactly as it does now. All 337 automated tests still pass.
- The plain CSS, Blade and vanilla JavaScript stack, with no build step.
- Accessibility: readable contrast, and status never shown by colour alone.
- Colours, typeface and layout may all change (pending the supervisor's agreement, since
  `docs/web-prototype.html` came from the proposal).
