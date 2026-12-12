# Spec: Identity and admin

**Capability id:** `identity-admin`
**Status:** Approved for implementation on the isolated feature branch only. Merge to `main`, deployment, migration, and seeding remain separate release gates.

## Objective

Provide safe session-based access to the `/admin` Filament panel and controlled staff/user/role administration. Only authenticated, active users with `panel.access` and an approved management permission should enter the panel. Identity administration must enforce least privilege on the server, protect Super Admin status, and isolate preview administrator setup from production operations.

### Existing behavior (source-audited)

Laravel uses the web/session guard and Eloquent `User` provider. The Filament panel is registered at `/admin` with its built-in login and authentication middleware. `User` implements Filament panel access checks: active status, `panel.access`, and at least one approved management permission are required. Spatie roles and hashed passwords are used. The admin panel exposes gated User and Role resources. User editing permits role and active-state changes; role editing permits permission assignment. `PreviewDatabaseSeeder` has explicit Neon host/database/schema checks and requires preview seeding enablement and strong preview-admin credentials. The general `DatabaseSeeder` also has an `ADMIN_EMAIL`/`ADMIN_PASSWORD` Super Admin path without the same preview-target safeguards.

### Proposed missing work

Add automated authorization and seeder tests; resolve the RoleResource delete override concern; specify exact permission reconciliation; define safeguards for self/final-admin deletion and deactivation; document isolated seeder invocation and protect the general seeder path. Decide recovery, verification, and MFA policy before adding or changing such flows. These are requirements for later approval, not claims about current behavior.

## Tech Stack

- Laravel 13.44.1; PHP 8.3+ (Render image PHP 8.4.27).
- Filament 5.12.3; Livewire 4.4.10; Spatie Laravel Permission 8.5.2.
- PostgreSQL 17 on a separate Neon preview database; Laravel session/web authentication and Eloquent.
- Existing `composer.lock` governs installed dependencies; do not infer runtime deployment state from version constraints alone.

## Commands

Run from the repository root. These commands describe local verification only; they do not authorize preview or production database access.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan route:list
```

`npm run build` and `php artisan route:list` are reported passing in the supplied project state. The repository has no `tests/` directory, and `php artisan test` is not defined as a usable test command in the current project. `composer test` exists in `composer.json` but delegates to `php artisan test`; do not claim it passes. Add and agree on a test runner before relying on test commands.

## Project Structure

- `app/Models/User.php` — user identity and panel-access predicate.
- `app/Providers/Filament/AdminPanelProvider.php` — panel registration and authentication configuration.
- `app/Filament/Concerns/Gated.php` — shared permission gates.
- `app/Filament/Resources/UserResource.php` and `app/Filament/Resources/RoleResource.php` — user and role administration.
- `app/Filament/Resources/{UserResource,RoleResource}/Pages/` — resource pages.
- `config/auth.php`, `bootstrap/app.php`, `bootstrap/providers.php` — auth and application registration.
- `database/migrations/` — users and permission schema.
- `database/seeders/PreviewDatabaseSeeder.php`, `database/seeders/DatabaseSeeder.php` — distinct preview and general seeding paths.
- `tests/` — does not exist currently; future isolated tests require approval and must not target Neon or production.

## Code Style

Follow the existing typed method signatures, Laravel/Filament fluent builders, short focused methods, and explicit permission checks. Example from `app/Support/Money.php`:

```php
public static function toKobo(float|int|string $naira): int
{
    return (int) round(((float) $naira) * 100);
}
```

Keep authorization decisions server-side. Name permissions consistently with the established dotted identifiers, and avoid putting credentials in source, logs, or examples.

## Testing Strategy

There are no repository-owned test files at present. Later tests should use an isolated test database and the project’s actual Filament/Spatie stack. Cover guest login redirect; active/inactive and permission-specific panel access; list/create/edit/delete authorization; direct RoleResource deletion; exact role matrix; user form validation and role assignment; protection of Super Admin and the final active administrator; and seeder guardrails, reruns, and refusal cases. Verify guard-name alignment and cache invalidation. Seeder tests must fake target verification or use disposable local test infrastructure only; never connect a test to the approved Neon preview or production.

## Boundaries

- **Always:** Enforce panel and resource authorization on the server; keep preview credentials private; distinguish the guarded preview seeder from general seeding; preserve active-user and `panel.access` conditions unless an approved spec revision changes them.
- **Ask first:** Email verification, MFA, password reset/recovery, user population scope, case-insensitive identity matching, exact permission reconciliation, self-deactivation/deletion policy, and migration or role-matrix changes.
- **Never:** Use cPanel or a production database; alter the main website or DNS; run either seeder against production; expose credentials; weaken a gate to make preview access convenient.

## Success Criteria

- Panel access accepts an authenticated active user only when `panel.access` and at least one approved management permission are present; each denial case has a separate automated assertion.
- Users without `settings.manage` cannot read or mutate user/role administration, including direct actions and role deletion.
- The Super Admin protection, self-account behavior, and final-admin protection are explicit and covered by tests.
- Seeded roles match the approved permission matrix exactly, or an explicitly approved preserve-extra policy is tested and documented.
- Preview seeding refuses every target except the approved isolated Neon preview database, validates unique normalized emails and credentials, and preserves active preview administrator credentials on rerun.
- The general seeder’s admin-creation path cannot be invoked unexpectedly in a production context; operational instructions identify the safe preview-only entrypoint without disclosing secrets.

## Open Questions

- Is the Admin role intentionally excluded from `settings.manage`, and should it have an identity-management capability?
- Is email verification, MFA, or password recovery required?
- May an administrator deactivate or delete their own account, or the final active Super Admin?
- Should preview seeding reconcile role permissions exactly or preserve manually added grants?
- What approved environment and invocation run `DatabaseSeeder` versus `PreviewDatabaseSeeder`, and what production guard is required?
- Should UserResource be limited to staff/admin identities rather than every `User` record?
- Are preview email matching and uniqueness case-insensitive for existing records?
