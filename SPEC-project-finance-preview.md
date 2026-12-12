# Spec: Project and finance preview

**Capability id:** `project-finance-preview`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Track projects handed off from accepted quotations, their milestones, staffing and dates, and finance information behind appropriate permissions. Any preview payment behavior must be fail-closed against live providers. The approved prototype boundary excludes live gateways and real payment transactions; the exact preview treatment must be resolved before implementing or testing checkout.

### Existing behavior (source-audited)

Accepted quotations convert to a Project keyed by quotation and create four default milestones. Project progress is the rounded fraction of milestones completed. Confirmed payments are summed against contract value. Checkout code can initialize Paystack, Flutterwave, or Monnify when credentials and settings permit; a pending Payment is created before initialization. Preview seeding refuses enabled gateways, but runtime `PaymentService` has no preview/environment restriction. Balance calculation ignores pending payments; verification permits provider amounts greater than or equal to the stored amount, and Paystack/Monnify do not check returned currency. Finance UI is embedded in `ProjectResource`, whose resource access requires `projects.manage`; the payment repeater additionally checks `finance.manage`. No gateway state or provider behavior was checked at runtime.

### Proposed missing work

Since live transactions are explicitly out of scope, specify a hard preview denial for every gateway path, including start, callback, and webhook. If a non-transactional demonstration is desired, decide whether to use a clearly labeled local simulation with no provider request or payment record semantics that could imply receipt. Harden project conversion, finance permissions, manual adjustment/audit policy, and payment state model only after approval. Do not implement sandbox checkout without a later explicit change to the boundary.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- Filament 5.12.3; Livewire 4.4.10; Spatie Permission 8.5.2.
- PostgreSQL 17 on separate Neon; Eloquent and Laravel HTTP client.
- Existing Paystack, Flutterwave, Monnify adapters, `PaymentService`, and integer-kobo `Money` helper are present, but preview use is prohibited pending explicit approval.
- DomPDF 3.1.2; Node/Vite assets.

## Commands

From repository root. No payment, DB, deployment, or seeder command is part of this draft.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

`npm run build` and `php artisan route:list` are reported passing. There is no `tests/` directory and `php artisan test` is not defined as a usable current test command; `composer test` delegates to it. Future tests must use `Http::fake()` and isolated fixtures, with no live credentials or provider requests.

## Project Structure

- `app/Models/Project.php`, `Milestone.php`, `Payment.php`, `Quotation.php`, `Setting.php`, `User.php` — contract, finance, and permission data.
- `app/Services/QuotationService.php` — quotation-to-project handoff.
- `app/Services/PaymentService.php`, `app/Services/Payments/Gateway.php`, `Paystack.php`, `Flutterwave.php`, `Monnify.php` — existing payment code, not approved for live preview use.
- `app/Http/Controllers/PaymentController.php`, `QuotationController.php` — public response and payment routes.
- `app/Filament/Resources/ProjectResource.php`, `app/Filament/Resources/ProjectResource/Pages/EditProject.php` — project and embedded finance controls.
- `app/Filament/Widgets/StatsOverview.php`, `app/Filament/Concerns/Gated.php` — aggregate and gate logic.
- `config/payments.php`, `routes/web.php`, `database/migrations/2026_01_01_000003_create_enquiry_quotation_project_tables.php` — provider config, route surface, schema.
- `tests/` — absent; future isolated tests must not make provider calls.

## Code Style

Use integer-kobo amounts and explicit typed conversion as in `app/Support/Money.php`:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

Keep provider boundaries behind the existing gateway abstraction. Preview rejection must occur before outbound HTTP and must be testable directly, not merely hidden in the UI.

## Testing Strategy

No current test files exist. Tests must use an isolated database and `Http::fake()`; no live credentials are permitted. Cover accepted-quote conversion idempotency, contract snapshot, milestones, progress, and rejected conversion states. Test direct action and HTTP paths with gateway settings enabled and production-style credentials configured in test doubles, asserting preview checkout fails before any outbound request. If future approval permits payment integration, add separate provider verification tests for exact amount, NGN currency, reference, paid status, failed/refunded transitions, pending reservations, concurrency, duplicate callback, and signature validation. Finance authorization tests must cover `projects.manage` only, `finance.manage` only, both, and neither. Test manual changes and financial aggregates once their intended policies are settled.

## Boundaries

- **Always:** Deny real payment transactions in preview; enforce finance permissions server-side; use kobo; preserve an auditable contract-to-project link; fake provider HTTP in tests.
- **Ask first:** Whether preview should show simulated payment UI, any future sandbox gateway, balance reservations, verification rules, refund/status handling, finance-only route/resource access, manual edits and audit fields, and financial aggregate definitions.
- **Never:** Call live payment gateways, enter or store real card/bank/payment data, make real transactions, or add gateway credentials to preview; use production/cPanel databases; alter the main website or DNS.

## Success Criteria

- An accepted quotation creates at most one project and the approved milestones; project contract value matches the accepted quotation snapshot.
- Preview start, callback, and webhook routes cannot issue provider requests or mark any payment as received, regardless of settings or available secrets.
- If a no-money simulation is later approved, it is visibly labeled as simulation and cannot produce a confirmed real payment or financial receipt.
- Finance read/write access is consistently enforced and tested for all relevant permission combinations.
- Project progress, revenue, and outstanding definitions are explicit and tested, including empty milestones, refunds, pending values, and overpayment treatment if those states are in scope.
- No test or acceptance flow calls an external payment provider or creates a real payment transaction.

## Open Questions

- Should preview payment functions be fully unavailable, or should a local no-money simulation be displayed? No sandbox or live checkout is currently approved.
- Should pending payments reserve contract balance, expire, or be reconciled?
- If future sandbox work is separately approved, must every provider enforce exact amount, NGN currency, reference, and explicit paid state?
- Should `finance.manage` alone permit payment access without `projects.manage`?
- Are manual payment edits allowed, and what reason/audit metadata is required?
- How should refunds, pending receipts, cancelled projects, fees, and overpayments affect dashboard aggregates?
- Does quote acceptance always create a project immediately, or may staff defer conversion?
