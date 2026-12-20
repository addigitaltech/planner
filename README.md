# AD Smart Project Planner

A Laravel application for presenting web/software packages, collecting project requirements, estimating prices, and managing enquiries, quotations, projects, milestone payments, and catalogue settings. This is the integrated application, not the original overlay-only ZIP.

## Runtime and locked stack

The Composer lock resolves Laravel **13.44.1**, Filament **5.12.3**, Livewire **4.4.10**, Spatie Laravel Permission **8.5.2**, and Laravel DomPDF **3.1.2**. The application requires PHP **8.3+** and extensions including `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, and `zip`. The production cPanel configuration is documented separately in [`deploy/README-CPANEL.md`](deploy/README-CPANEL.md).

The original overlay targeted Laravel 11, Filament 3, Livewire 3, and Tailwind 3. The integrated code was upgraded to the locked stack above. Regression coverage is maintained in `tests/Feature`; CI runs the suite and forward migrations against PostgreSQL 16 to catch issues relevant to Neon.

## Preserved Planner functionality

| Area | Existing behavior retained |
|---|---|
| Catalogue and pricing | Categories, pages, features, hosting options, versioned prices, internal costs, packages, discounts, free/custom/range/per-unit/recurring pricing. Values remain server-calculated in integer kobo. |
| Dependency engine | Mandatory, auto-select, recommend, and exclusive rules; cycle protection; removal impact and required-dependency handling. |
| Customer flow | Landing page, package selection, dependency-aware planner, live estimate, project questions, save/resume, rate limiting, idempotent submission, success page, WhatsApp handoff. |
| Enquiries and documents | Enquiry snapshots, signed enquiry PDFs, quotation PDFs, uploaded customer files served through authorization checks, and customer/admin notifications. |
| Administration | Filament catalogue/pricing/dependency tools, enquiries, quotations, projects/milestones/payments, settings, FAQs, testimonials, staff, roles/permissions, and activity/audit records. |
| Quotations and payments | Shareable expiring quotation links, accept/decline flow, project creation from accepted quotation, and optional Paystack/Flutterwave/Monnify integrations with server verification and idempotent webhooks. Gateways are disabled by default. |

## Render + Neon preview

`render.yaml` and `Dockerfile` define an isolated Render Free Docker service backed by a separate Neon PostgreSQL project. The Render image builds locked Composer and npm dependencies, serves only Laravel's `public/` directory, and uses a patched PHP 8.4 image. Render generates the preview key at runtime; Neon connection credentials are entered as the protected `DB_URL` secret, never committed.

The startup script runs only forward migrations against the configured Neon database. It does not seed catalogue data, create an administrator, or enable payment gateways. Review [`deploy/README-Render-Neon.md`](deploy/README-Render-Neon.md) for setup and smoke tests. A local PostgreSQL 16 migration and feature-test run validates database-engine compatibility; the protected production Neon database is not used by local tests.

Render Free services sleep after 15 minutes without traffic, and their local files are ephemeral. Neon Free compute scales to zero after five minutes. This environment is for preview only, not production. Uploaded files can disappear when Render sleeps or redeploys.

## Local build and tests

Install PHP, Composer, Node.js, and npm, then run:

```bash
composer install
npm ci
npm run build
php artisan package:discover
php artisan route:list
APP_ENV=testing php artisan test
```

The default test configuration uses an in-memory SQLite database, so `pdo_sqlite` is required. For PostgreSQL compatibility testing, provide a disposable PostgreSQL database and set `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` before running `APP_ENV=testing php artisan test`. The GitHub Actions workflow performs this PostgreSQL run automatically. Never connect local tests to the production Neon database.

## Security and operations

- Client-submitted prices are not trusted; the server recalculates estimates and quotation totals.
- Staff access is permission-based, and Filament panel entry also requires the `panel.access` permission.
- Payment gateway credentials are optional and must be supplied privately. Test in each provider's sandbox before enabling a gateway.
- Private uploads, logs, and caches are runtime data and are not included in release archives.
- Do not commit `.env` files, credentials, API tokens, production database URLs, or generated keys.
