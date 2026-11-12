# The stack, explained plainly

Written for someone new to Laravel. Everything uses your own project as the example,
because these are the terms an examiner will ask you to explain at the viva.

---

## The one thing to understand first

Follow a single request through your system. A student opens your home page and sees
**"Nasi Lemak Run — RM3.50 — Aina Sofea."** Seven things happen:

| # | Step | What it does | Where it lives |
|---|---|---|---|
| 1 | **Route** | The switchboard. Matches the URL `/` to some code. | `routes/web.php` |
| 2 | **Controller** | The coordinator. Decides what data to fetch and which page to show. | `app/Http/Controllers/ListingController.php` |
| 3 | **Model (Eloquent)** | Fetches the data. Talks to MySQL so you don't write SQL. | `app/Models/Listing.php` |
| 4 | **MySQL** | Your actual `listings` table. | the database |
| 5 | **Blade view** | The HTML template the data gets poured into. | `resources/views/listings/index.blade.php` |
| 6 | **Tailwind** | The CSS classes that make it look right. | inside the Blade file |
| 7 | **Alpine.js** | Small interactions once it reaches the browser. | inside the Blade file |

**Steps 2, 3 and 5 are MVC** — Controller, Model, View. When an examiner says
*"explain the architecture of your system,"* this table is the answer.

**Why MVC matters (the viva answer):** it separates concerns. Data logic, page logic and
presentation live in different files, so a change or a bug in one is contained rather than
spreading through the whole application.

---

## Laravel

A **framework** for PHP. It ships with solved versions of the problems every web app has —
routing, database access, login, sessions, file uploads — so you build features instead of
plumbing. It enforces the MVC structure described above.

---

## Blade

Laravel's **template engine**. Files end in `.blade.php`. They are ordinary HTML with
placeholders where data gets inserted.

```blade
<h4>{{ $listing->title }}</h4>
<p>RM{{ $listing->price }}</p>

@foreach ($listings as $listing)
    <div>{{ $listing->title }}</div>
@endforeach

@if ($listing->availability_status === 'available')
    <span>Available</span>
@endif
```

- `{{ $variable }}` means **"print this value here"** (and escapes it safely against XSS).
- `@foreach`, `@if`, `@else` are loops and conditions.
- Blade compiles down to plain PHP before it runs — it is a convenience, not a separate language.

Blade is the **V** in MVC.

---

## Tailwind CSS

A **CSS framework**. Instead of writing a separate stylesheet with class names you invent,
you apply many small ready-made classes directly in the HTML. Each class does one thing.

**Traditional CSS — two files to keep in sync:**

```html
<button class="order-btn">Order Now</button>
```
```css
.order-btn {
  background: #0d631b;
  color: white;
  padding: 11px 22px;
  border-radius: 9999px;
}
```

**Tailwind — one file:**

```html
<button class="bg-green-800 text-white px-6 py-3 rounded-full">Order Now</button>
```

Reading those classes: `bg-` background, `text-` text colour, `px-` horizontal padding,
`py-` vertical padding, `rounded-full` fully rounded corners.

**Your Stitch export is already written in Tailwind.** That is why its code is full of
`class="flex items-center gap-sm..."`. You are not starting from scratch on styling.

---

## Alpine.js

A **very small JavaScript library** for small interactions — opening a dropdown, switching
tabs, toggling a menu — without the weight of React or Vue. It is written as attributes
directly on your HTML.

```html
<div x-data="{ open: false }">
    <button @click="open = !open">Filters</button>
    <div x-show="open">...</div>
</div>
```

Use it for interface polish, not for business logic. Business logic belongs in the Controller.

---

## Eloquent

Laravel's **ORM** (Object-Relational Mapper). It lets you treat database rows as PHP objects,
so you rarely write SQL by hand.

```php
// instead of: SELECT * FROM listings WHERE availability_status = 'available'
$listings = Listing::where('availability_status', 'available')->get();

// instead of a JOIN across listings and users
$sellerName = $listing->seller->name;
```

Those relationships (`$listing->seller`) are exactly the associations drawn on your class
diagram. **This is why the class diagram has no `user_id` attribute** — in object code you
write `$listing->seller`, not `$listing->user_id`. The foreign key only appears in the ERD.

---

## Migration

A PHP file that **describes a database table**. You run `php artisan migrate` and Laravel
creates or updates the tables for you.

```php
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100);
    $table->string('slug', 100)->unique();
    $table->enum('type', ['service', 'product'])->default('service');
    $table->timestamps();
});
```

Migrations are **version control for your database**. Anyone can rebuild the whole schema from
scratch by running one command — which is why the migration checklist in `docs/data-model.html`
is written as migrations rather than raw SQL.

---

## Seeder

A file that **inserts sample data** so you have something to look at while developing —
your categories, a few test students, some listings. Run with `php artisan db:seed`.

---

## Filament

A package that **generates an admin panel from your Eloquent models**. Rather than hand-building
your six admin screens (users, listings, orders, payments, urgent requests, reviews), you describe
each resource and Filament produces the tables, filters, forms and actions.

---

## The supporting tools

| Tool | What it is |
|---|---|
| **Artisan** | Laravel's command-line helper. `php artisan make:model`, `php artisan migrate`, `php artisan serve`. |
| **Composer** | Package manager for **PHP**. Installs Laravel and Filament. `composer require ...` |
| **npm** | Package manager for **JavaScript**. Installs Tailwind and Alpine. `npm install` |
| **Vite** | Bundles and compiles your CSS and JS. `npm run dev` while developing. |
| **Laragon** | Bundles PHP, MySQL and a web server on Windows so `student-marketplace.test` works locally. |
| **HeidiSQL** | A visual tool for browsing your MySQL tables. |
| **PHPUnit** | The testing framework. `php artisan test` |

---

## Where each term sits in your project

```
SoSmart/
├── app/
│   ├── Http/Controllers/     ← Controllers  (the C in MVC)
│   └── Models/               ← Eloquent models  (the M)
├── database/
│   ├── migrations/           ← table definitions
│   └── seeders/              ← sample data
├── resources/
│   ├── views/                ← Blade templates  (the V)
│   └── css/, js/             ← Tailwind and Alpine entry points
├── routes/web.php            ← the switchboard
└── docs/                     ← the design documents
```

---

## Likely viva questions on the stack

**"Why did you choose Laravel?"**
It implements MVC, which separates data, logic and presentation into distinct layers. That
keeps the codebase manageable and limits how far an error can propagate. It also provides
authentication, migrations and file handling out of the box, so development effort went into
the marketplace features rather than rebuilding standard infrastructure.

**"Explain MVC in your system."**
Use the seven-step table at the top of this file. Walk through one real request.

**"Why Blade rather than a JavaScript framework like React?"**
The system is server-rendered and form-driven — browse, order, upload proof, review. There is
no requirement for a single-page application, and Blade keeps the whole request cycle in one
language and one framework, which suits the project's scope and timeline.

**"Why Tailwind?"**
The interface was designed in Google Stitch, which exports Tailwind markup directly. Using the
same framework meant the approved design could be carried into the implementation without
being rewritten, keeping the built system faithful to the documented design.
