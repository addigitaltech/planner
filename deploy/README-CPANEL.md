# cPanel deployment notes

This guide is separate from the Render + Neon preview. It describes general deployment requirements for a cPanel host and contains no account-specific hostnames, paths, or credentials.

## Requirements

The integrated application requires PHP 8.3 or later and the extensions `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, a PDO database driver, `tokenizer`, `xml`, and `zip`. The cPanel host must provide Composer-compatible locked dependencies, HTTPS, writable `storage/` and `bootstrap/cache/` directories, and a supported MySQL or MariaDB database.

Keep Laravel source, `vendor/`, `.env`, and private storage outside the public document root when the hosting plan allows it. Point only the application's domain to Laravel's `public/` directory. Do not place `.env` or database credentials under a publicly served directory.

## Private production environment

Create a private `.env` in the Laravel application root. Set `APP_ENV=production`, `APP_DEBUG=false`, a valid unique `APP_KEY`, and the dedicated application's database connection. Use file sessions and cache, a synchronous queue, and log mail until the host's external services are configured. Keep payment credentials unset and gateways disabled until they are authorized and tested in provider sandboxes.

Never include production credentials, environment files, private uploads, logs, or runtime caches in source control or release archives. Configure the first administrator only through a private, approved process. Do not use a database shared with another application.

## CLI initialization

Review every forward migration and independently verify that the dedicated application database is empty before first initialization. Run Artisan commands only through the host's authenticated Terminal/SSH or an approved provider-run CLI operation. Do not use a public setup route. Do not run `migrate:fresh`, reset, rollback, or destructive migrations against production data.

After initialization, verify `/up`, the public application routes, database access, authentication, permissions, assets, HTTPS, and mobile layouts. Keep a backup and a tested Planner-only rollback path before changing the live document root.
