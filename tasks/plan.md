# AD Smart Project Planner Preview Completion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use subagent-driven development or executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Complete the existing Laravel Planner into a tested, operational prototype on the current free Render preview and separate free Neon database, without touching production hosting or enabling real payments.

**Architecture:** Keep the existing Laravel, Filament, Livewire, PostgreSQL, and service structure. Add isolated PHPUnit coverage first, then implement the approved six capabilities in dependency order. Deploy only from `main`; develop on a feature branch so incomplete changes do not trigger Render auto-deploys. No schema change is planned by default; if a new constraint proves necessary, stop for separate approval before adding or applying a migration.

**Tech Stack:** Laravel 13.44.1, PHP 8.3+, Filament 5.12.3, Livewire 4.4.10, Spatie Laravel Permission 8.5.2, PHPUnit 12.5, PostgreSQL 17 on Neon, Render free Docker web service, Node/Vite.

**Spec:** `CAPABILITY-MAP.md`; `SPEC-identity-admin.md`; `SPEC-catalogue-pricing.md`; `SPEC-customer-planner.md`; `SPEC-enquiry-quotation-delivery.md`; `SPEC-project-finance-preview.md`; `SPEC-preview-qa.md`.

## Global constraints

- Use only the existing free Render preview service and its separate free Neon `planner_preview` database. Add no paid service, add-on, worker, or scheduler.
- Never use or modify cPanel, the production database, the main website, main-domain DNS, or email configuration.
- Keep `APP_DEBUG=false`; never print or commit credentials, `APP_KEY`, database URLs, admin passwords, or provider keys.
- Do not create or enable a real payment gateway, make provider requests, or create a real payment transaction.
- Preserve the current database. Do not drop, truncate, or rewrite records. No migration is planned unless an additive change is shown to be necessary and separately approved.
- Never direct tests to Neon `planner_preview`; use a local isolated test database. Live-preview QA is read-only except for the explicitly authorized baseline seed.
- Store and calculate money as integer kobo. Never expose `price_internal` or floor prices to customers.
- Keep the preview catalogue clearly labeled as demo data. Do not seed clients, enquiries, quotations, projects, or payments.
- Keep mail log-only, queue synchronous, and preview storage/session/cache behavior documented. Do not add a public setup or installation route.

## Recommended preview-safe defaults

1. **Identity:** Keep the active-user, `panel.access`, and management-permission panel gate. Only an active Super Admin may grant or remove the Super Admin role. Block self-deactivation and changes that would leave no active Super Admin. MFA and password recovery remain out of this prototype. The UserResource manages staff accounts only; client identities remain in the separate Client model.
2. **Seeding:** Preserve manually added role permissions on reruns. Refuse the general `DatabaseSeeder` in `APP_ENV=production`; use only the guarded `PreviewDatabaseSeeder` for Render. The seed hook is off unless `PREVIEW_SEEDING_ENABLED=true`. Configure admin credentials privately in Render, never in chat or source. Disable the flag after a successful run. Do not add a web installer.
3. **Prices:** Resolve the latest currently effective version by `effective_from DESC, id DESC`. Show range minimum and maximum. Show recurring charges separately from one-time total and tax. Treat absent/custom prices as “custom quote required,” not free. Retain the engine’s best-single-generic-discount rule. Hide `optional` and `alternative` dependency choices until their behavior is specified.
4. **Save/resume:** Keep the 30-day bearer link, show it only on the page, and do not email it. Do not persist phone, WhatsApp, or uploads in a saved configuration. Give clear expired/invalid-link feedback. Keep uploads private and remove stored files if submission persistence fails.
5. **Quotes:** Permit one open quotation per enquiry. Repeated draft preparation reuses the draft; after decline or expiry, staff may prepare a new quotation. Only an explicit accept/decline on a sent, unexpired quote changes state. Acceptance and one-project handoff are atomic. Preserve the existing planned status and four default milestones.
6. **Payments and delivery:** Public payment start/callback/webhook paths are blocked in preview even if credentials or database settings are present. Do not add a simulated checkout. Manual finance entries remain staff-only and are labeled as preview records, not receipts. Mail stays in log mode; no scheduled worker is added.
7. **Preview operations:** Add an explicit, default-off startup seed hook because the available Render connector has no Artisan console. While enabled it runs only the guarded idempotent preview seeder after migrations. The operator turns it off after success. Do not invoke it during implementation or QA until the required private environment values are present and the seed action is explicitly released.

## Review focus

- **Tampered planner state:** inactive IDs, hidden questions, invalid option values, skipped steps, or missing required answers must be rejected server-side; test in `PlannerValidationTest`.
- **Ambiguous price rows:** overlapping, expired, future, tied, range, recurring, and missing prices must produce the documented deterministic display; test in `PricingEngineTest`.
- **Replay and concurrent workflow actions:** repeated submissions, quotation decisions, and project conversion must not create duplicate records or inconsistent states; test in `PlannerPersistenceTest` and `QuotationWorkflowTest`.
- **Privileged identity changes:** direct resource actions, role deletion, self-deactivation, and removal of the final active Super Admin must be denied; test in `AdminAccessTest` and `UserLifecycleTest`.
- **Preview-provider misconfiguration:** gateway credentials or enabled settings must never cause provider HTTP in preview; wrong seed targets must fail before writes; test in `PreviewPaymentsTest` and `PreviewSeedGuardTest`.

---

## Task 1: Establish a runnable isolated test harness

**Capability:** `preview-qa` foundation.

**Files:**
- Modify: `composer.json`
- Create: `phpunit.xml`
- Create: `tests/TestCase.php`
- Create: `tests/Unit/MoneyTest.php`

**Interfaces:**
- Produces: `composer test` runs `vendor/bin/phpunit`; PHPUnit uses an isolated SQLite `:memory:` database, array cache/session, synchronous queue, and array mail by default.

- [x] **Step 1: Add the PHPUnit configuration and a Money baseline test.** Assert `Money::toKobo('12.34') === 1234` and `Money::toKobo(120000) === 12000000`.
- [x] **Step 2: Run the existing test command to confirm the known runner failure.** Before the fix, `composer test` failed on invalid `config:clear` script arguments before reaching `artisan test`.
- [x] **Step 3: Point Composer’s `test` script directly at PHPUnit.** Preserve existing Composer dependencies; add no test package.
- [x] **Step 4: Verify the harness.** `composer validate --no-check-publish` and `composer test` pass locally with two Money assertions; tests use SQLite `:memory:` and do not connect to Neon.
- [x] **Step 5: Commit** as `test: establish isolated PHPUnit harness` (`d0fc885`).

## Task 2: Enforce admin-panel and role-resource gates

**Capability:** `identity-admin`.

**Files:**
- Modify: `app/Models/User.php`
- Modify: `app/Filament/Concerns/Gated.php`
- Modify: `app/Filament/Resources/RoleResource.php`
- Create: `tests/Feature/AdminAccessTest.php`

**Interfaces:**
- Consumes: Filament’s existing `/admin` panel, Spatie roles/permissions, and the user panel-access predicate.
- Produces: resource authorization enforced on direct actions as well as navigation visibility; Super Admin role deletion remains denied.

- [x] **Step 1: Write `AdminAccessTest` cases.** Assert guests are sent to login; inactive users, users without `panel.access`, and users with only `panel.access` cannot enter; an active user with `panel.access` and one approved management permission can enter; a user without `settings.manage` cannot mutate User or Role resources; `Super Admin` cannot be deleted through the resource action.
- [x] **Step 2: Run `composer test -- --filter=AdminAccessTest`;** expected result before implementation is failure on any missing gate or unsupported test route.
- [x] **Step 3: Implement the minimal model/resource authorization changes.** Keep existing dotted permission names and server-side checks.
- [x] **Step 4: Run the targeted test and full `composer test`;** targeted passed (9 tests / 30 assertions) and full passed (11 tests / 32 assertions).
- [x] **Step 5: Commit** as `fix: enforce admin resource permissions` (`990fcde`).

## Task 3: Protect user and Super Admin lifecycle actions

**Capability:** `identity-admin`.

**Files:**
- Modify: `app/Filament/Resources/UserResource.php`
- Modify: `app/Filament/Resources/UserResource/Pages/CreateUser.php`
- Modify: `app/Filament/Resources/UserResource/Pages/EditUser.php`
- Create: `tests/Feature/UserLifecycleTest.php`

**Interfaces:**
- Consumes: `settings.manage` authorization from Task 2.
- Produces: role assignment and active-state transitions validated server-side; only an active Super Admin can grant/remove the Super Admin role.

- [ ] **Step 1: Write `UserLifecycleTest` cases.** Assert a non-Super-Admin cannot assign the Super Admin role; self-deactivation is rejected; deactivating or demoting the final active Super Admin is rejected; an authorized change to an ordinary user succeeds.
- [ ] **Step 2: Run `composer test -- --filter=UserLifecycleTest`;** expected result before implementation is failure on the unsafe transition cases.
- [ ] **Step 3: Add the smallest validation/action guard in the Filament create/edit lifecycle.** Do not add account recovery or MFA.
- [ ] **Step 4: Run targeted and full tests;** confirm role state and active state remain unchanged on rejected actions.
- [ ] **Step 5: Commit** as `fix: protect the final preview administrator`.

## Task 4: Make preview-seed target checks independently testable

**Capability:** `identity-admin` and `preview-qa`.

**Files:**
- Create: `app/Support/PreviewSeedGuard.php`
- Modify: `database/seeders/PreviewDatabaseSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Create: `tests/Unit/PreviewSeedGuardTest.php`
- Create: `tests/Feature/DatabaseSeederSafetyTest.php`

**Interfaces:**
- Produces: `PreviewSeedGuard::assertAllowed(bool $enabled, string $driver, ?string $host, string $database): void`; it throws before any write unless seeding is enabled, the driver is `pgsql`, the host ends in `.neon.tech`, and database name is exactly `planner_preview`.
- Produces: the general `DatabaseSeeder` refuses to run under `APP_ENV=production` before any records are written.

- [ ] **Step 1: Write `PreviewSeedGuardTest` and `DatabaseSeederSafetyTest` cases.** Cover disabled flag, wrong driver, missing/non-Neon host, wrong database, the one allowed preview target, and production refusal before the general seeder writes.
- [ ] **Step 2: Run both targeted tests;** expected result before implementation is failure because the guard does not exist and the general seeder has no production refusal.
- [ ] **Step 3: Call `PreviewSeedGuard` before preview-seeder credential reads or writes, and add a production-environment refusal at the start of `DatabaseSeeder::run()`.** Keep the existing credential validation, role matrix, catalogue idempotency, payment-disabled check, and no-client/project/payment behavior. Preserve extra manually granted permissions on reruns.
- [ ] **Step 4: Run both targeted tests and the full suite.** Do not run either seeder against Neon in this task.
- [ ] **Step 5: Commit** as `test: isolate preview seeder target guard`.

## Task 5: Complete dependency and required-page administration

**Capability:** `catalogue-pricing`.

**Files:**
- Modify: `app/Services/DependencyEngine.php`
- Modify: `app/Filament/Resources/DependencyResource.php`
- Modify: `app/Filament/Resources/CategoryResource.php`
- Create: `tests/Feature/CatalogueConfigurationTest.php`

**Interfaces:**
- Consumes: `DependencyEngine::resolve(array $chosen, array $excluded = []): array`, `validate(array $selected): array`, and `wouldCreateCycle(string $parent, string $child, ?int $ignoreRuleId = null): bool`.
- Produces: staff can configure supported rules and category-page required/order pivot values; customer resolution remains deterministic and deduplicated.

- [ ] **Step 1: Write `CatalogueConfigurationTest` cases.** Cover mandatory and auto-select transitivity, shared-child deduplication, recommendations not being selected, exclusive conflict rejection, cycle refusal, and category-page `is_required`/`sort_order` persistence. Assert unsupported `optional` and `alternative` choices are not offered for new rules.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure for missing pivot controls and unsupported choices.
- [ ] **Step 3: Implement supported rule selection and a category-page association editor** that stores the existing `category_pages` pivot fields. Do not add schema.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `feat: complete catalogue dependency controls`.

## Task 6: Make pricing deterministic and complete its admin validation

**Capability:** `catalogue-pricing`.

**Files:**
- Modify: `app/Services/PricingEngine.php`
- Modify: `app/Models/PriceVersion.php`
- Modify: `app/Filament/Resources/PriceResource.php`
- Create: `tests/Unit/PricingEngineTest.php`

**Interfaces:**
- Consumes: `PricingEngine::quote(array $sel): array`, `PriceVersion::current()`, and integer-kobo money values.
- Produces: quote result retains `total`, `total_max`, `recurring_total`, `has_custom`, `lines`, and `rejected`; effective price ties use `effective_from DESC, id DESC`.

- [ ] **Step 1: Write `PricingEngineTest` cases.** Cover current/future/expired/tied versions; fixed, starting, range, custom, free, and per-unit methods; quantity; one-time hosting; recurring separation; package savings plus at most one generic discount; tax and rounding; inactive/invalid IDs; and non-disclosure of internal-cost fields.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure for tied versions, missing maximum validation, or any behavior that contradicts the approved defaults.
- [ ] **Step 3: Implement the deterministic effective-version selection and `PriceResource` validation.** Require `amount_max >= amount` for range prices and expose `effective_to`; keep internal prices behind `pricing.internal.view`.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `fix: make preview pricing deterministic`.

## Task 7: Add safe package-item persistence for the existing pivot table

**Capability:** `catalogue-pricing`.

**Files:**
- Create: `app/Services/PackageItemSync.php`
- Create: `tests/Unit/PackageItemSyncTest.php`

**Interfaces:**
- Produces: `PackageItemSync::forPackage(int $packageId): array` and `PackageItemSync::sync(int $packageId, array $items): void`; accepted item rows use `item_type` `page|feature` and an integer `item_id`.

- [ ] **Step 1: Write tests** for retrieval, deduplication, rejection of unsupported types/invalid IDs, replacement of one package’s rows, and preserving all other packages’ rows.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure because the service does not exist.
- [ ] **Step 3: Implement persistence against the existing `package_items` table only.** Do not create or alter schema.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `feat: add package item synchronization`.

## Task 8: Add package administration

**Capability:** `catalogue-pricing`.

**Files:**
- Create: `app/Filament/Resources/PackageResource.php`
- Create: `app/Filament/Resources/PackageResource/Pages/ListPackages.php`
- Create: `app/Filament/Resources/PackageResource/Pages/CreatePackage.php`
- Create: `app/Filament/Resources/PackageResource/Pages/EditPackage.php`
- Create: `tests/Feature/PackageResourceTest.php`

**Interfaces:**
- Consumes: `PackageItemSync::forPackage()` and `sync()` from Task 7.
- Produces: a `catalogue.manage`-gated resource for existing `packages` fields `name`, `price` (integer kobo), `is_active`, and page/feature package items.

- [ ] **Step 1: Write `PackageResourceTest` cases.** Assert permission-gated list/create/edit, valid item associations persist, duplicate items are deduplicated, and invalid item types or prices are rejected.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure because the resource is not registered.
- [ ] **Step 3: Add resource pages and the package-item form.** Store only schema-backed data through the Task 7 service.
- [ ] **Step 4: Run targeted and full tests;** verify Filament navigation and route registration.
- [ ] **Step 5: Commit** as `feat: add package administration`.

## Task 9: Add discount administration

**Capability:** `catalogue-pricing`.

**Files:**
- Create: `app/Filament/Resources/DiscountResource.php`
- Create: `app/Filament/Resources/DiscountResource/Pages/ListDiscounts.php`
- Create: `app/Filament/Resources/DiscountResource/Pages/CreateDiscount.php`
- Create: `app/Filament/Resources/DiscountResource/Pages/EditDiscount.php`
- Create: `tests/Feature/DiscountResourceTest.php`

**Interfaces:**
- Produces: a `pricing.manage`-gated resource for the existing `discounts` columns `name`, `type`, `value`, `min_items`, `starts_at`, `ends_at`, and `is_active`.

- [ ] **Step 1: Write `DiscountResourceTest` cases.** Assert only authorized staff can manage discounts; percentage values are 0–100; fixed values are non-negative kobo; start/end windows are valid; active state is persisted.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure because the resource is not registered.
- [ ] **Step 3: Implement the resource and conditional validation** for percent versus fixed discounts.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `feat: add discount administration`.

## Task 10: Validate planner steps, answers, and customer-facing estimates

**Capability:** `customer-planner`.

**Files:**
- Modify: `app/Livewire/Planner.php`
- Modify: `resources/views/livewire/planner.blade.php`
- Create: `tests/Feature/PlannerValidationTest.php`

**Interfaces:**
- Consumes: `Planner::go(int $step): void`, `Planner::submit()`, `PricingEngine::quote()`, and configured `Question` type/options/visibility fields.
- Produces: all required visible answers and selected catalogue IDs are revalidated on submit; UI steps and price wording match server results.

- [ ] **Step 1: Write `PlannerValidationTest` cases.** Cover direct step skipping, no category, missing required visible answer, hidden question answers, invalid dropdown value, malformed number, stale/inactive ID, and disallowed upload. Assert invalid submissions create no enquiry.
- [ ] **Step 2: Run targeted tests;** expected result before implementation is failure on the bypass cases.
- [ ] **Step 3: Validate the question type before persistence** (`yesno`, dropdown, number, text, file); re-evaluate `show_if`; constrain step transitions. Render recurring totals separately, range bounds, and “custom quote required” for custom/missing prices.
- [ ] **Step 4: Run targeted and full tests;** also run `npm run build` to validate the Blade/Vite-facing changes.
- [ ] **Step 5: Commit** as `fix: validate planner submissions server side`.

## Task 11: Make planner resume, retry, and upload handling safe

**Capability:** `customer-planner`.

**Files:**
- Modify: `app/Livewire/Planner.php`
- Modify: `app/Models/SavedConfiguration.php`
- Modify: `app/Http/Controllers/FileController.php`
- Create: `tests/Feature/PlannerPersistenceTest.php`

**Interfaces:**
- Consumes: the existing unique `project_enquiries.idempotency_key`, unique saved-configuration token, and 30-day expiry.
- Produces: a stable per-session submission idempotency token; private staff-only file retrieval; no orphan uploads on failed persistence.

- [ ] **Step 1: Write `PlannerPersistenceTest` cases.** Assert same-session retry/reload creates one enquiry and one client; successful completion rotates/consumes the token; unknown/expired resume links give clear feedback; save state omits phone, WhatsApp, and uploads; failed DB persistence removes files; unauthorized file requests fail.
- [ ] **Step 2: Run targeted tests;** expected result before implementation is failure for reload replay and cleanup cases.
- [ ] **Step 3: Implement session-stable idempotency and failure cleanup.** Preserve the 30-day token; do not email resume links or make uploads public.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `fix: make planner resume and retries safe`.

## Task 12: Make quotation decisions and project handoff atomic

**Capability:** `enquiry-quotation-delivery`.

**Files:**
- Modify: `app/Services/QuotationService.php`
- Modify: `app/Models/Quotation.php`
- Modify: `app/Http/Controllers/QuotationController.php`
- Modify: `app/Filament/Resources/QuotationResource.php`
- Create: `tests/Feature/QuotationWorkflowTest.php`

**Interfaces:**
- Preserves `QuotationService::fromEnquiry(Enquiry $e, ?int $userId = null): Quotation`, `respond(Quotation $q, bool $accept): bool`, and `convertToProject(Quotation $q): Project`.
- Produces: explicit valid decision parsing, one open quote per enquiry, immutable sent/accepted snapshot, and atomic one-project/four-milestone handoff using the existing unique `projects.quotation_id` constraint.

- [ ] **Step 1: Write `QuotationWorkflowTest` cases.** Cover repeated draft preparation, second open quote rejection, a new quote after declined/expired, invalid public tokens, signed PDF expiry and path traversal, invalid decisions, unsent/expired decisions, accept/decline, replayed accept, rollback on handoff failure, one project, four default milestones, and log-only mail behavior.
- [ ] **Step 2: Run targeted tests;** expected result before implementation is failure for invalid decision and duplicate/concurrent transition cases.
- [ ] **Step 3: Lock the enquiry/quotation in a transaction and validate eligibility before changing quote, enquiry, or project state.** Do not allow client-controlled amounts or state changes. Keep outbound mail log-only in preview.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `fix: make quote acceptance and project handoff atomic`.

## Task 13: Enforce finance permission boundaries in project administration

**Capability:** `project-finance-preview`.

**Files:**
- Modify: `app/Filament/Resources/ProjectResource.php`
- Create: `tests/Feature/FinancePermissionTest.php`

**Interfaces:**
- Consumes: existing `projects.manage` resource permission and `finance.manage` payment-field permission.
- Produces: consistent server-side financial visibility/write checks; finance-only users without `projects.manage` do not bypass the project resource gate.

- [ ] **Step 1: Write `FinancePermissionTest` cases.** Test neither permission, `projects.manage` only, `finance.manage` only, and both; assert contract totals and payment fields are hidden from unauthorized users and direct updates are denied. Also verify milestone progress for empty, partial, and complete milestone sets, and confirm financial totals count only confirmed payments.
- [ ] **Step 2: Run the targeted test;** expected result before implementation is failure if direct actions bypass visibility rules.
- [ ] **Step 3: Align resource/action authorization and label manually entered preview ledger records clearly.** Do not create seeded payments or receipts.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `fix: enforce finance access in project administration`.

## Task 14: Fail closed on every preview payment-provider path

**Capability:** `project-finance-preview`.

**Files:**
- Modify: `app/Services/PaymentService.php`
- Modify: `app/Http/Controllers/PaymentController.php`
- Modify: `config/payments.php`
- Modify: `render.yaml`
- Create: `tests/Feature/PreviewPaymentsTest.php`

**Interfaces:**
- Consumes: existing payment route/controller and gateway abstraction.
- Produces: `payments.preview_mode=true` on the Render preview; checkout, callback, and webhook requests are denied before provider HTTP or payment confirmation.

- [ ] **Step 1: Write `PreviewPaymentsTest` cases.** Set test-only provider keys and gateway settings, exercise start/callback/webhook paths, and assert denial, no confirmed payment, and zero outbound HTTP requests.
- [ ] **Step 2: Run targeted tests;** expected result before implementation is failure because `PaymentService` has no preview guard.
- [ ] **Step 3: Add an explicit preview-mode guard before payment creation, verification, or outbound calls.** Keep no-money simulation out of scope; set the non-secret preview flag in `render.yaml`; do not add provider credentials.
- [ ] **Step 4: Run targeted and full tests.**
- [ ] **Step 5: Commit** as `fix: disable provider payments in preview`.

## Task 15: Add a default-off private preview seed hook

**Capability:** `preview-qa`.

**Files:**
- Create: `deploy/render/seed-preview.sh`
- Modify: `deploy/render/start.sh`
- Modify: `deploy/README-Render-Neon.md`
- Create: `tests/Shell/preview-seed-hook.sh`

**Interfaces:**
- Produces: after the existing reviewed migrations, startup invokes only `Database\Seeders\PreviewDatabaseSeeder` when `PREVIEW_SEEDING_ENABLED=true`; all other starts skip seeding. The seeder remains the authoritative Neon/database/credential guard.

- [ ] **Step 1: Write a shell test using a stub `php` executable.** Assert the disabled/default path makes no Artisan call and the enabled path invokes only `db:seed --class=Database\Seeders\PreviewDatabaseSeeder --force`.
- [ ] **Step 2: Run `sh tests/Shell/preview-seed-hook.sh`;** expected result before implementation is failure because the hook does not exist.
- [ ] **Step 3: Add the hook after migration and before Apache starts.** Keep seeding off by default; document the private Render variable sequence and the need to turn it off after a successful run. Do not add a web route.
- [ ] **Step 4: Verify** `sh -n deploy/render/start.sh deploy/render/seed-preview.sh` and the shell test. Do not enable the flag or seed Neon in this task.
- [ ] **Step 5: Commit** as `feat: add opt-in guarded preview seed hook`.

## Task 16: Verify and release the preview candidate

**Capability:** `preview-qa`.

**Files:**
- No application files unless a test exposes a defect; any new change returns to its owning task and test cycle.

**Interfaces:**
- Consumes: all prior task acceptance tests and the current Render/Neon preview.
- Produces: a reviewed feature-branch candidate and a read-only smoke report; merge to `main` remains a release gate because it triggers Render auto-deploy.

- [ ] **Step 1: Run local verification from the feature branch.** Run `composer validate --no-check-publish`, `composer test`, `vendor/bin/pint --test`, `npm ci`, `npm run build`, `php artisan route:list`, shell-hook tests, and `docker build -t planner-preview-qa .`.
- [ ] **Step 2: Review changed files and secrets.** Confirm no `.env`, generated key, DB URL, password, API token, provider key, or production file was added; confirm only additive/no migrations are present.
- [ ] **Step 3: Obtain release approval before merging to `main`.** Pushing the feature branch does not trigger the configured Render `main` deployment.
- [ ] **Step 4: After merge approval, verify Render deploy and read-only routes** `/up`, `/`, `/planner`, and `/admin/login`; confirm assets load, no debug page is exposed, and logs contain no secrets. Check Neon with read-only aggregate queries only.
- [ ] **Step 5: Run the guarded baseline seed only after private admin environment values are configured and the user confirms the release gate.** Verify role/catalogue counts without printing administrator identifiers; confirm no clients, enquiries, quotations, projects, or payments were seeded; turn off the seed flag and redeploy.
- [ ] **Step 6: Report preview login route, seed status, QA results, and any remaining user-only credential entry.** Never claim a seeder run unless the database rows confirm it.

## Dependency order and release gates

1. Task 1 establishes the test harness.
2. Tasks 2–4 complete `identity-admin` and seed safety.
3. Tasks 5–9 complete `catalogue-pricing`.
4. Tasks 10–11 complete `customer-planner`.
5. Task 12 completes `enquiry-quotation-delivery`.
6. Tasks 13–14 complete `project-finance-preview` with provider payments blocked.
7. Tasks 15–16 complete `preview-qa` and release verification.

Work on a feature branch. Do not merge to `main`, trigger Render deployment, run migrations, or run the seeder until the user approves this plan and the relevant release gate. Render’s existing startup already runs forward migrations; any newly proposed migration requires separate review and approval before merge.
