# Render + Neon preview

This deployment path is for preview and compatibility testing only. It uses the existing Laravel application and does not change the cPanel deployment or any production database.

## What the Blueprint configures

`render.yaml` creates a Render Free Docker web service. The image builds Composer dependencies and Vite assets from the lockfiles. It uses PHP 8.4.27 with PostgreSQL support. The startup script requires a Render-generated `APP_KEY_B64`, converts it to Laravel's `base64:` key format, and runs forward migrations against `DB_URL` before Apache starts. It never runs seeders, resets, rollbacks, or destructive migrations. No administrator account or catalogue sample records are created. Payment gateway secrets are not configured.

The Render Blueprint prompts for `DB_URL` as a secret. Set it to the **direct** Neon PostgreSQL connection string and retain `sslmode=require`. Do not paste it into Git, a commit, an issue, or chat. `DB_CONNECTION` is set to `pgsql`. Laravel's existing `config/database.php` reads the connection URL from `DB_URL`.

## Setup

1. Create a separate Neon project for this preview and keep it on the Free plan. Use its default empty database; do not connect the cPanel database.
2. In Neon, copy the direct PostgreSQL connection string for the new project. Keep its `sslmode=require` parameter.
3. In Render, create a Blueprint instance from this repository's `render.yaml`, select the `main` branch, and enter the Neon string only in the protected `DB_URL` prompt. Leave the Render plan at Free.
4. Wait for the Docker build and first deployment. The health check uses Laravel's `/up` route. Review Render logs if the migration or health check fails.
5. Test the public landing page, `/planner`, `/admin/login`, assets, database-backed pages, and mobile layouts. No admin login exists until a separately approved account-creation step is completed.

A first request after idle may take time because Render spins down Free web services after 15 minutes without traffic and Neon scales Free compute to zero after five minutes. Files written to the Render container, including uploaded files, are ephemeral and can be lost on sleep or redeploy. Keep this preview free; do not select paid plans or enable paid add-ons without separate approval.

The project previously passed local release QA against SQLite and MariaDB. PostgreSQL/Neon compatibility is a separate validation target; the first deployment is not considered verified until the fresh Neon migrations and application smoke tests pass.
