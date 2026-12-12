# Spec: Operational preview QA

**Capability id:** `preview-qa`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Verify the Planner as an operational preview on a free Render service with a separate free Neon PostgreSQL database. The preview uses clearly labeled demo catalogue data within the working application; it is not a separate static mockup. QA must cover build/startup, routes, database compatibility, the customer-to-staff workflow, access boundaries, and safe denial of all real payment transactions.

### Current state (reported; distinguish from future verification)

The application seeder was committed as `a2e6623`, and its Render deploy is live. Neon `planner_preview` has nine migrations applied and all relevant data tables are empty. **The seeder has not been reported as run; this specification does not claim it ran.** The current database therefore has no seeded demo catalogue data. The repository has no `tests/` directory; `php artisan test` is not defined as a usable command. `php artisan route:list` and `npm run build` pass. The Render blueprint describes a PHP 8.4.27 Apache web service, PostgreSQL connection, local file sessions/cache/storage, synchronous queue, and log mail. Its startup runs forward migrations. The blueprint has no scheduler or worker service. README states Neon/PostgreSQL validation is pending. These details are source/configuration and user-provided state, not a new live verification by this specification task.

### Existing behavior (source-audited)

Docker builds Vite assets and runs Laravel under Apache; the Render start script requires `APP_KEY_B64` and `DB_URL`, adapts to Render `PORT`, runs migrations, and starts Apache. Render configuration uses TLS-required PostgreSQL, file session/cache, synchronous queue, local filesystem, log mail, and no payment credentials. Startup does not seed data or start a scheduler/worker. The seeder itself has safeguards for a Neon host and database named `planner_preview`, but no seeder execution is asserted here. Identified unverified risks include generated key format compatibility, PostgreSQL migration/runtime behavior, ephemeral file state, missing scheduler, log-only mail, and payment route/controller enforcement.

### Proposed missing work

After approval, verify the deployed free preview and direct Neon connection in controlled QA; establish the operational demo-data state through the guarded seeder only with explicit authorization; validate the build image, PostgreSQL migrations and representative application behavior; test route and permission boundaries and the fail-closed payment policy. Resolve whether scheduler/expiry and persistent session or upload storage are required. No such verification or seeder run is part of this document-writing task.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- Filament 5.12.3; Livewire 4.4.10; Spatie Permission 8.5.2; DomPDF 3.1.2.
- PostgreSQL 17 on Neon; free Render Docker web service; Node/Vite asset build.
- Docker/Apache startup, Laravel migrations, local ephemeral storage and log mail as currently configured.

## Commands

Run local, non-deployment checks from repository root:

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

The last two commands are reported passing. Current tests are absent, and `php artisan test` is not defined as a usable current command. Do not treat `composer test` as passing; it delegates to `php artisan test`. The following commands are **not authorized by this draft** and must not be run without explicit approval and confirmed target: `php artisan migrate --force`, `php artisan db:seed --class=PreviewDatabaseSeeder`, any production migration/seeding command, Render deployment/configuration changes, and payment/provider calls.

## Project Structure

- `Dockerfile` — multi-stage asset/application image build.
- `render.yaml`, `deploy/render/start.sh`, `deploy/render/000-default.conf` — Render service, startup, and Apache configuration.
- `deploy/README-Render-Neon.md`, `README.md` — deployment notes and smoke guidance.
- `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js` — dependency and asset build inputs.
- `routes/web.php`, `routes/console.php`, `bootstrap/app.php` — routes, scheduler declarations, health endpoint.
- `config/database.php`, `session.php`, `cache.php`, `mail.php`, `filesystems.php`, `queue.php`, `payments.php` — runtime service configuration.
- `database/migrations/` — PostgreSQL schema application.
- `database/seeders/PreviewDatabaseSeeder.php` — guarded demo/bootstrap data path; not claimed executed.
- `public/build/` — generated Vite assets.
- `tests/` — absent; a runnable test inventory is required for future acceptance.

## Code Style

Use explicit environment/config boundaries and keep startup failures visible without printing secrets. Existing `app/Support/Money.php` PHP pattern:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

QA changes should be represented as tests or documentation only after approval; this specification package itself does not change deployment or application files.

## Testing Strategy

No repository test suite is present. Later QA should add actual assertions and run them only on isolated test infrastructure. Build and inspect the Docker image, required PHP modules, Apache document root/`PORT` binding, and Vite manifest. On the approved preview only, verify `/up`, landing/planner pages, assets, admin route expectations, authorization, signed URLs, throttles, and payment endpoints failing closed. On the separate Neon preview, verify connection TLS, nine existing migrations, repeat startup migration behavior, PostgreSQL JSON/constraints/transactions, and representative reads/writes. Verify key format without printing it; confirm no credentials are logged. Check demo fixtures are clearly labeled and present only after an explicitly approved seeder run. Verify log mail without sending real messages. State whether scheduled tasks are inactive or separately approved. No test may use production or cPanel services or call a live gateway.

## Boundaries

- **Always:** Use only the free Render preview and separate free Neon `planner_preview`; keep credentials private; record demo content clearly; distinguish current database state from intended seeded preview; use fake mail/provider calls in tests.
- **Ask first:** Any deployment, environment-variable, migration, seeder, storage, scheduler, queue, mail, or preview-data operation; persistent service additions; any change to the existing QA boundary.
- **Never:** Use cPanel, production databases, the main website, DNS changes, paid services, live payment gateways, or real payment transactions. Never claim the seeder ran unless independently confirmed after authorization.

## Success Criteria

- A reproducible Render build includes needed PHP/PostgreSQL support, builds Vite assets, binds to Render `PORT`, serves only `public/`, and passes `/up` health check.
- The stable `APP_KEY_B64` input is valid for Laravel without being logged; direct Neon TLS access and all migrations work against the separate free `planner_preview` database.
- PostgreSQL smoke coverage exercises schema and application behavior; successful source inspection alone is not accepted as DB compatibility proof.
- The approved preview catalogue is operational and clearly labeled as demo data in the application. Its data state is verified rather than assumed; the current reported state is empty tables and no asserted seeder run.
- QA documents ephemeral session/cache/upload behavior, synchronous queues, log-only mail, and the absence of a running scheduler unless separately approved and verified.
- Public and protected routes, authorization, throttles, signed links, and direct payment/webhook rejection behave as specified.
- An automated test command runs real repository-owned assertions and exits successfully after the test suite is approved and added.
- No QA step changes production/cPanel resources, main website, DNS, paid services, live gateway configuration, or real payment state.

## Open Questions

- Does Render `generateValue` produce an `APP_KEY_B64` value with the exact encoding and decoded length expected by `start.sh`? How will this be verified without exposing it?
- Is automatic `migrate --force` at every startup approved for the separate preview database, and what migration/rollback policy applies?
- Are file-backed sessions/cache acceptable across sleeps, restarts, and instances? Are durable uploads required in preview?
- Are quotation expiry or pruning schedules required? If yes, what free-only scheduling mechanism is approved?
- Is synchronous queue behavior and log-only mail sufficient for reviewers?
- Should payment routes be absent or return explicit safe denial in preview? Which controller-level behavior is the accepted contract?
- Which precise customer/staff smoke journeys define end-to-end preview acceptance?
- What approved event will populate the currently empty Neon tables with clearly labeled demo catalogue data, given that the deployed seeder is not claimed to have run?
