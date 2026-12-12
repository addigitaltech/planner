# Spec: Customer planner

**Capability id:** `customer-planner`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Provide an operational customer journey that selects project categories, configures pages/features, answers relevant questions, reviews a clear estimate, captures contact and project details, and submits a traceable enquiry. Use clearly labeled demo catalogue data in the preview. Enforce the same validation and quote rules on the server as in the rendered UI.

### Existing behavior (source-audited)

The Livewire planner presents category selection, configuration and questions, estimate and hosting, contact details, then submission. It resolves dependency rules, adds required category pages, and recalculates estimates from database records. Submission validates contact/consent and uploads, rate-limits by IP, saves client/enquiry/items and snapshots in a transaction, then attempts staff and customer notifications. Save-for-later stores selected state, answers, and most details behind a 30-day token; it excludes phone/WhatsApp and uploads. The link is shown in the current page but not emailed. Completion provides a reference, estimate, signed PDF link, WhatsApp link, and homepage link.

### Proposed missing work

Constrain navigation and repeat required-question validation at submit; validate dynamic answers against type/options/visibility and fixed-choice details; make idempotency survive reload/retry; define resume delivery, expiry feedback, and persisted fields; make upload cleanup failure-safe; explain range maximum, missing-price meaning, and recurring cadence; ensure the completion view reflects the saved snapshot. These behaviors are not established by the inspected source.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- Livewire 4.4.10 for planner lifecycle, validation, and uploads; Eloquent/PostgreSQL 17 on Neon.
- Filament 5.12.3 and Spatie Permission 8.5.2 for staff-side controls.
- Existing `PricingEngine`, `DependencyEngine`, Laravel local storage, rate limiter, mail/notification queue, and signed URLs.
- Node/Vite asset build; DomPDF 3.1.2 for PDF output.

## Commands

Run from repository root. Do not direct any command at production or cPanel resources.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

`npm run build` and `php artisan route:list` are reported passing. There is no `tests/` directory, and `php artisan test` is not defined as a usable test command. `composer test` invokes it but is not verified runnable. Do not run migrations, seeding, or mail/payment integrations under this specification task.

## Project Structure

- `app/Livewire/Planner.php` — planner state, navigation, validation, save/resume, submission.
- `resources/views/livewire/planner.blade.php` — planner interface and estimate presentation.
- `resources/views/landing.blade.php`, `resources/views/components/layouts/app.blade.php` — entry and shared layout.
- `app/Services/PricingEngine.php`, `app/Services/DependencyEngine.php` — quote and selection rules.
- `app/Models/SavedConfiguration.php`, `Enquiry.php`, `Question.php`, `PriceVersion.php` — persistence and question/pricing records.
- `app/Services/QuotationService.php` — downstream quotation snapshot consumer.
- `app/Http/Controllers/FileController.php`, `routes/web.php` — protected file routes and application routes.
- `database/migrations/2026_01_01_000001_create_catalogue_tables.php`, `2026_01_01_000002_create_pricing_tables.php`, `2026_01_01_000003_create_enquiry_quotation_project_tables.php` — relevant schema.
- `tests/` — absent; proposed location for future isolated tests.

## Code Style

Keep Livewire actions explicit, validate state server-side, and use Laravel typed PHP and concise fluent calls. Existing `app/Support/Money.php` pattern:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

Do not rely on rendered choices alone as an authorization or validation boundary.

## Testing Strategy

No tests are present. Later isolated feature tests should cover step transitions and direct action calls; category requirements; each question type, options, condition visibility, required answers and files; allowed fixed-choice values; server-side price refresh and correct range/recurring display; consent, rate limiting, persisted snapshots, and mail failures. Test idempotent resubmission including page reload; save/resume with valid, expired, unknown, and reused tokens; and defined treatment of contact fields and uploads. Fake storage, mail, and notifications. Verify file cleanup on transaction failure and staff-only download rules. Do not send real email or run tests against preview or production services.

## Boundaries

- **Always:** Treat client inputs as untrusted; revalidate on submit; calculate prices on the server; keep uploads private; associate submitted snapshots with the enquiry; clearly identify demo catalogue content in preview.
- **Ask first:** Save/resume email behavior, persisted personal data/uploads, token reuse/retention, question-type contract, customer price wording, idempotency key design, and file retention policy.
- **Never:** Display real customer data in demo flows; contact real payment gateways; use production/cPanel databases; modify the main website or DNS; publish private uploads.

## Success Criteria

- Users cannot skip required steps or submit without a category, required visible answers, valid details, consent, and approved uploads, including through direct component actions.
- Question and fixed-choice values are validated against configured type, options, and visibility; malformed or hidden-question answers are rejected.
- A repeated submission/retry, including after reload, creates one intended enquiry and one set of side effects under the approved idempotency policy.
- Save/resume behavior is explicit and gives understandable feedback for expired/unknown links; retained fields, privacy, and expiry match approved policy.
- Failed persistence does not leave orphaned uploaded files; staff access remains authenticated and permission-gated.
- Estimate and success display match the saved snapshot, explain range bounds and recurring cadence, and do not label missing-price custom items as free/included unless that meaning is approved.
- The operational preview uses clearly labeled demo catalogue content rather than a disconnected static mockup.

## Open Questions

- Should save-for-later send an email link? Should phone/WhatsApp or uploads persist? What retention period applies?
- What should expired/invalid resume links do, and are tokens reusable or single-use?
- Which answer types and exact server-side validation rules are supported?
- Must all required questions be enforced on submit regardless of UI flow?
- What do starting, range, custom, free, included, and missing prices mean to a customer?
- Does the success page show saved snapshot amounts or refreshed prices?
- What are approved semantics for optional/alternative dependencies?
- What retention and cleanup policy applies to uploads?
