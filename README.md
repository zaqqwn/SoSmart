# SoSmart

**Student Marketplace with Urgent Request System** is a UiTM Final Year Project built
with Laravel, Blade, plain CSS, vanilla JavaScript, and MySQL.

Start with [SystemContext.md](SystemContext.md). It contains the complete and current project
rules, architecture, finalised database design, system flows, progress, fixes, tests, and next
development steps.

## Local access

- Website: `http://sosmart.test`
- Database: `sosmart`
- Test database: `sosmart_testing`

Laragon's Apache and MySQL services must be running.

## Run the test suite

```powershell
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan test
```

The latest verified baseline is **327 tests and 1,652 assertions, all passing** (12 November 2026).
