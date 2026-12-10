<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DoctorCommand extends Command
{
    protected $signature = 'planner:doctor';
    protected $description = 'Check that this server is correctly configured for production';

    public function handle(): int
    {
        $fail = 0;
        $check = function (string $label, bool $ok, string $hint = '') use (&$fail) {
            $ok ? $this->line("  <info>✓</info> $label") : $this->line("  <error>✗</error> $label" . ($hint ? "  → $hint" : ''));
            if (! $ok) $fail++;
        };
        $this->info('Server');
        $check('PHP ' . PHP_VERSION . ' (needs 8.3+)', version_compare(PHP_VERSION, '8.3.0', '>='), 'cPanel → MultiPHP Manager');
        foreach (['intl', 'mbstring', 'pdo_mysql', 'openssl', 'fileinfo', 'gd', 'zip', 'curl', 'xml', 'dom', 'ctype', 'json', 'tokenizer'] as $x) $check("PHP extension: $x", extension_loaded($x), 'cPanel → Select PHP Version → Extensions');
        $this->info('Application');
        $check('APP_KEY set', (bool) config('app.key'));
        $check('APP_ENV=production', app()->environment('production'), 'set APP_ENV=production');
        $check('APP_DEBUG=false', ! config('app.debug'), 'debug pages leak secrets');
        $check('APP_URL uses https', str_starts_with((string) config('app.url'), 'https://'), 'install AutoSSL and use https');
        $check('storage/ writable', is_writable(storage_path()), 'chmod -R 775 storage');
        $check('bootstrap/cache writable', is_writable(base_path('bootstrap/cache')), 'chmod -R 775 bootstrap/cache');
        $check('Storage link present', file_exists(public_path('storage')), 'php artisan storage:link');
        $check('Frontend assets built (public/build)', file_exists(public_path('build/manifest.json')), 'run npm run build locally and upload public/build');
        $this->info('Database & jobs');
        try { DB::connection()->getPdo(); $ok = true; } catch (\Throwable $e) { $ok = false; }
        $check('Database connection', $ok, 'check DB_* in .env');
        $check('Migrations ran', $ok && \Illuminate\Support\Facades\Schema::hasTable('price_versions'), 'php artisan migrate --force');
        $check('Filament notifications table', $ok && \Illuminate\Support\Facades\Schema::hasTable('notifications'), 'run the reviewed forward migrations');
        $check('Queue driver configured', filled(config('queue.default')), 'set QUEUE_CONNECTION to sync or a provider-supported driver');
        $mailer = (string) config('mail.default');
        $mailer === '' || $mailer === 'log'
            ? $this->line('  – Mail delivery disabled (optional; messages are logged until a mail transport is configured).')
            : $this->line("  <info>✓</info> Mail transport selected: $mailer");
        $this->info('Payments (optional)');
        foreach (['paystack' => 'secret', 'flutterwave' => 'secret', 'monnify' => 'api_key'] as $g => $k) $this->line('  ' . (config("payments.gateways.$g.$k") ? '<info>✓</info>' : '–') . " $g keys");
        $this->newLine();
        $fail ? $this->error("$fail problem(s) found.") : $this->info('All checks passed.');
        return $fail ? self::FAILURE : self::SUCCESS;
    }
}
