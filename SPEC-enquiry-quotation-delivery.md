# Spec: Enquiry, quotation, and delivery

**Capability id:** `enquiry-quotation-delivery`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Turn valid customer planner submissions into staff-managed enquiries, quotations that preserve the approved estimate snapshot, and a consistent accepted-quote handoff to one project. Ensure status changes and project creation are explicit, validated, idempotent, and traceable. Preview delivery remains a demo flow and must not transact real payments.

### Existing behavior (source-audited)

Planner submission saves a new Client, Enquiry, price/configuration snapshots, enquiry items, and uploads, with an idempotency key checked from the mounted component. Staff notifications and customer confirmation are attempted after persistence. EnquiryResource is permission-gated and can create a draft quotation. `QuotationService` copies snapshot data, recalculates totals, and marks the enquiry `quotation_prepared`. QuotationResource edits, recalculates, sends/resends email with a public token, and offers conversion. A public token page permits accept/decline for an open sent quotation. Acceptance updates quote/enquiry and calls project conversion. Conversion creates one project per quotation and four default milestones. An hourly expiry command is defined in console schedule source, but the deployed service has no scheduler. Uploads are stored before the enquiry transaction and there is no inspected cleanup hook. `fromEnquiry` has no duplicate guard or unique enquiry constraint; unsupported response decisions are treated as decline; status updates are not one shared transaction.

### Proposed missing work

Approve repeat quotation policy, response-state rules, expiry boundaries, and project status. Add atomic state transitions, duplicate protection, rollback consistency, bounded adjustments, client-reuse policy, and upload cleanup according to approved retention policy. Verify queue and scheduler behavior only in the allowed preview. These are not current guarantees.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- Filament 5.12.3; Livewire 4.4.10; Spatie Permission 8.5.2.
- PostgreSQL 17 on separate Neon; Laravel mail/notifications and queue configuration.
- DomPDF 3.1.2; signed URLs; local private storage; `PricingEngine`, `DependencyEngine`, and `QuotationService`.
- Node/Vite for frontend assets.

## Commands

From repository root; these local verification commands do not trigger database/deployment actions.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

`npm run build` and `php artisan route:list` are reported passing. No `tests/` directory exists, and `php artisan test` is not defined as a usable test command. `composer test` invokes it and is not verified runnable. Do not invoke migration, seeding, mail, scheduler, or gateway operations under this draft.

## Project Structure

- `app/Livewire/Planner.php` — enquiry creation source.
- `app/Models/Client.php`, `Enquiry.php`, `EnquiryItem.php`, `Quotation.php`, `QuotationItem.php`, `QuotationAdjustment.php`, `Project.php`, `Milestone.php` — workflow data.
- `app/Services/QuotationService.php` — quotation preparation and conversion.
- `app/Http/Controllers/QuotationController.php`, `PdfController.php`, `FileController.php` — public response/PDF and protected file endpoints.
- `app/Filament/Resources/EnquiryResource.php`, `QuotationResource.php`, `ProjectResource.php` — staff workflow.
- `app/Notifications/NewEnquiry.php`, `app/Mail/EnquiryConfirmation.php`, `app/Mail/QuotationSent.php` — message construction.
- `routes/web.php`, `routes/console.php`, `app/Console/Commands/ExpireQuotations.php` — routes and expiry command/schedule declaration.
- `database/migrations/2026_01_01_000003_create_enquiry_quotation_project_tables.php` — related schema.
- `resources/views/quote.blade.php`, `resources/views/emails/`, `resources/views/pdf/` — customer and document templates.
- `tests/` — absent; proposed isolated test location.

## Code Style

Use explicit PHP types and focused service methods. Existing `app/Support/Money.php` conversion pattern:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

Prefer server-calculated totals and database transactions around related state transitions; do not infer that current workflow already meets these proposed safeguards.

## Testing Strategy

No test suite is present. Later tests should cover Planner submission snapshots, unique references, replay/idempotency, upload validation, and notification dispatch with fakes. Service tests should exercise duplicate quotation preparation, adjustment caps/math, allowed state transitions, expiry boundary, acceptance/decline, conversion repeat, rollback, one-project/four-milestone invariant, and consistency across enquiry/quotation/project. Route tests should cover invalid tokens, invalid/missing decisions, throttles, signed URL expiry, permissions, and path traversal. Use isolated database transactions, `Storage::fake`, `Mail::fake`, and `Notification::fake`; never contact real mail, storage, or payment systems.

## Boundaries

- **Always:** Recalculate quote values server-side; preserve a traceable accepted quote snapshot; enforce permission gates; validate response decisions and workflow state; use fake delivery services in tests.
- **Ask first:** Multiple quotations per enquiry, client record reuse, adjustment range/stacking, project status at handoff, response concurrency/audit, email/PDF delivery, and upload retention/deletion.
- **Never:** Send real email or create real transactions as a test; access production or cPanel data; alter the main website or DNS; enable a live payment gateway.

## Success Criteria

- Replaying an approved idempotency key creates no duplicate client/enquiry/items or repeated side effects; behavior across reload is explicitly defined and tested.
- Quotation preparation follows an approved repeat/status policy and preserves the intended enquiry snapshot and pricing adjustments.
- Only an explicit valid accept/decline decision on an eligible, unexpired, sent quotation changes status.
- Acceptance creates at most one project and the approved milestone set; enquiry, quotation, and project state either complete atomically or remain unchanged on failure.
- Sending records state and token before delivery; delivery failure is observable and recoverable under an approved queue policy.
- Percentage adjustments obey the approved numeric bounds and calculation basis.
- Enquiry attachment and PDF access match approved staff/signed-link authorization, and cleanup/retention is defined.
- Preview communications are demonstrable without claiming external email delivery; no live payment or real transaction occurs.

## Open Questions

- May an enquiry have multiple quotations? What is the preparation/resend eligibility policy?
- Are unsupported response decisions rejected, and what concurrency/audit behavior applies to accept vs. decline?
- What project status follows acceptance, and when does enquiry status change relative to project creation?
- Should submissions with the same email reuse a Client record?
- What upload retention, orphan cleanup, and download-control requirements apply?
- Should quote emails attach PDFs or link to token pages? What queue retry and failure signal is required?
- Is percentage adjustment 0–100 inclusive, and what is the calculation basis for multiple adjustments?
- Are scheduler/worker services available in the preview, or are expiry and queued work manual/synchronous there?
