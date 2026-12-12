# Spec: Catalogue and pricing

**Capability id:** `catalogue-pricing`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Maintain the catalogue and its customer-visible configuration rules, and calculate deterministic server-side estimates using integer kobo. Customer submissions must not supply authoritative prices. Internal costs and floor prices must remain outside customer-facing quote output. The preview catalogue must use clearly labeled demo data in the operational application.

### Existing behavior (source-audited)

Migrations define categories, pages, features/groups, hosting, questions, category pivots, polymorphic dependencies, price versions, internal cost rows, packages, discounts, and settings. Pricing supports fixed, starting, range, custom, free, and per-unit methods; `PricingEngine` reloads active catalogue records and current price data server-side. It calculates non-hosting one-time subtotal, package savings, at most one generic discount, one-time hosting, tax from `Setting.tax_percent`, separate recurring total, range maximum, and custom-price status. It does not read internal costs. `DependencyEngine` resolves mandatory/auto-select additions, recommendations, exclusive conflicts, removal impacts, pull-rule cycles, and final validation. Filament resources cover categories, features, pages, hosting, dependencies, and prices. The inspected admin UI has no Package or Discount resources; category-page required/order pivot controls are absent; PriceResource lacks `effective_to` and visible required range maximum validation.

### Proposed missing work

Approve quote semantics for recurring amounts, ranges, absent prices, package and discount eligibility, and dependency rule values before changing engines or displays. Add deterministic effective-window selection, relational/configuration validation, missing admin controls where in scope, and tests. Optional and alternative values currently have no explicit resolver behavior; their intended semantics remain undecided.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- PostgreSQL 17 on separate Neon; Eloquent models and migrations.
- Filament 5.12.3; Livewire 4.4.10; Spatie Permission 8.5.2.
- `PricingEngine`, `DependencyEngine`, and integer-kobo `Money` helper; Node/Vite builds frontend assets.

## Commands

Run only from the repository root. Database migration and seeding commands are intentionally omitted because they require explicit target approval.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

`npm run build` and `php artisan route:list` are reported passing. No `tests/` directory exists, and `php artisan test` is not defined as a usable test command in the current project. `composer test` delegates to that unavailable command. Do not run migrations or seeders as part of these verification commands.

## Project Structure

- `database/migrations/2026_01_01_000001_create_catalogue_tables.php` — catalogue and dependency schema.
- `database/migrations/2026_01_01_000002_create_pricing_tables.php` — price-related schema.
- `app/Models/Category.php`, `Feature.php`, `FeatureCategory.php`, `Page.php`, `HostingOption.php`, `Dependency.php`, `PriceVersion.php`, `PriceInternal.php`, `Package.php`, `Discount.php`, `Setting.php` — catalogue and pricing models.
- `app/Services/PricingEngine.php`, `app/Services/DependencyEngine.php` — quote and dependency logic.
- `app/Support/Catalogue.php`, `app/Support/Money.php` — catalogue mapping and money handling.
- `app/Filament/Resources/` — existing category, feature, page, hosting, dependency, and price resources.
- `app/Livewire/Planner.php` and `resources/views/livewire/planner.blade.php` — customer-side consumer.
- `database/seeders/PreviewDatabaseSeeder.php` — guarded preview baseline/demo data; no claim that it has run.
- `tests/` — absent; future test location is proposed, not existing.

## Code Style

Use strict integer-kobo conversion and the project’s compact Laravel fluent-builder style. Existing `app/Support/Money.php` pattern:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

Prefer server-loaded prices and explicit result structures. Keep internal pricing separate from customer-visible quote lines.

## Testing Strategy

No project test files are present. After a test runner is approved, use isolated fixtures to cover every price method; current/future/expired/overlapping/tied versions; quantity and per-unit rules; recurring/tax/rounding; package matching and savings; discount limits and stacking; absent/inactive items; and non-disclosure of internal costs. Test dependency transitivity, shared children, exclusions, recommendations, exclusivity, cycles, removal modes, inactive rules, and approved optional/alternative semantics. Test Livewire submission and rendered labels against server-recomputed values. Test admin form access for `catalogue.manage`, `pricing.manage`, and `pricing.internal.view`. PostgreSQL integration tests must use a disposable isolated test database, never Neon preview or production.

## Boundaries

- **Always:** Recompute prices on the server; use integer kobo; keep internal costs out of public output; validate active catalogue membership; label preview catalogue records as demo data.
- **Ask first:** Recurring/tax treatment, range and starting-price semantics, package/discount scope, missing-price meaning, effective-window overlap policy, optional/alternative dependency behavior, history immutability, schema constraints, and new admin resource scope.
- **Never:** Treat client price values as authoritative; expose floor/internal cost; connect development/test tasks to production; use cPanel, change the main website or DNS, or enable live payment processing.

## Success Criteria

- Equivalent selections produce deterministic, non-negative integer-kobo estimates; no client-submitted amount overrides database prices.
- Effective-price windows, ties, range maximum, quantities, recurring cadence, tax, package, discount, and missing-price presentation follow approved examples and have assertions.
- Inactive or invalid selections are rejected, and category/page/feature association rules are enforced consistently in planner and direct engine calls.
- Dependency resolution is deterministic, deduplicated and cycle-safe; mandatory/exclusive rules validate consistently and optional/alternative semantics are approved and tested or excluded from selectable admin values.
- Admin screens expose every approved customer-impacting catalogue/pricing field, including required-page/order controls and effective date bounds; package/discount UI is included only if approved.
- Demo catalogue content can be identified as preview/demo in customer and staff experiences. Seeder behavior remains target-guarded and does not create customer transactions or enable gateways.

## Open Questions

- Are recurring prices included in displayed total/tax or shown separately, and how do quotation snapshots present them?
- What are the meanings and bounds of starting/range prices, including range quantities and required `amount_max`?
- May current price windows overlap? What deterministic tie-break rule applies, and are historical versions immutable?
- Should packages and discounts be administered through Filament? Can package and generic discounts stack?
- What customer-facing behavior is intended for `optional` and `alternative` dependencies and recommendation conflicts?
- Are required pages controlled by `category_pages.is_required`, mandatory rules, or both?
- Which category/item associations are valid, and how are inactive/deleted items handled?
- What are approved constraints for values, percentages, currency, and quantities?
- Should preview seeding preserve existing baseline content or reconcile approved fixture changes on reruns?
