<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class InstallCommand extends Command
{
    protected $signature = 'planner:install
        {--seed : Seed the sample catalogue; production seeding requires explicit first-admin credentials}
        {--confirm-empty-database : Confirm this is the new, dedicated, verified-empty Planner database}';

    protected $description = 'Safely initialize a new Planner database, optionally seed sample data, link storage, and warm production caches';

    public function handle(): int
    {
        if (file_exists(storage_path('installed'))) {
            $this->error('This release is already marked installed. Use reviewed forward-only Artisan commands for later updates.');
            return self::FAILURE;
        }

        if (! filled(config('app.key'))) {
            $this->error('APP_KEY is empty. Set it in the private .env file first.');
            return self::FAILURE;
        }

        if (app()->isProduction() && ! $this->option('confirm-empty-database')) {
            $this->error('Production setup requires --confirm-empty-database after the dedicated Planner database has been independently verified empty.');
            return self::FAILURE;
        }

        if (app()->isProduction() && (! filled(config('database.connections.mysql.database')) || ! filled(config('database.connections.mysql.username')))) {
            $this->error('Production DB_DATABASE and DB_USERNAME must identify the new dedicated Planner database/user. No installation commands were run.');
            return self::FAILURE;
        }

        if ($this->option('seed')) {
            $adminPassword = (string) env('ADMIN_PASSWORD', '');
            $adminEmail = (string) env('ADMIN_EMAIL', '');

            if (app()->isProduction() && $adminPassword === '') {
                $this->error('Production sample seeding requires ADMIN_EMAIL and a unique ADMIN_PASSWORD in the private .env file. No database changes were made.');
                return self::FAILURE;
            }

            if ($adminPassword !== '' && strlen($adminPassword) < 16) {
                $this->error('ADMIN_PASSWORD must contain at least 16 characters. No database changes were made.');
                return self::FAILURE;
            }

            if ($adminPassword !== '' && ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                $this->error('Set a valid ADMIN_EMAIL in the private environment file when creating the first administrator. No database changes were made.');
                return self::FAILURE;
            }
        }

        $storage = storage_path();
        $cache = base_path('bootstrap/cache');
        $public = public_path();
        foreach ([$storage => 'storage/', $cache => 'bootstrap/cache/', $public => 'public/'] as $path => $label) {
            if (! is_dir($path) || ! is_writable($path)) {
                $this->error("{$label} must exist and be writable by the PHP account before setup. No database changes were made.");
                return self::FAILURE;
            }
        }

        $link = public_path('storage');
        $target = storage_path('app/public');
        if (! is_dir($target) && ! @mkdir($target, 0770, true) && ! is_dir($target)) {
            $this->error('Could not prepare the private storage/app/public directory. No database changes were made.');
            return self::FAILURE;
        }

        if (file_exists($link) || is_link($link)) {
            if (! is_link($link) || realpath($link) !== realpath($target)) {
                $this->error('The public/storage path already exists and is not the expected Planner storage link. It was not changed; no database changes were made.');
                return self::FAILURE;
            }
        }

        try {
            $tables = DB::connection()->getSchemaBuilder()->getTableListing(null, false);
        } catch (Throwable) {
            $this->error('Could not inspect the configured database. No installation commands were run.');
            return self::FAILURE;
        }

        if ($tables !== []) {
            $this->error('Refusing to install because the configured database is not empty. No migrations or seeds were run.');
            return self::FAILURE;
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            $this->error('Migration failed. No later installation steps were run and no completion marker was written. Do not reset the database; review forward-only recovery with the host.');
            return self::FAILURE;
        }

        if ($this->option('seed') && $this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
            $this->error('Seeding failed. No later installation steps were run and no completion marker was written. Do not reset the database; review forward-only recovery with the host.');
            return self::FAILURE;
        }

        if (! (is_link($link) && realpath($link) === realpath($target)) && $this->call('storage:link') !== self::SUCCESS) {
            $this->error('Could not create the storage link. No completion marker was written. Do not reset the database; review forward-only recovery with the host.');
            return self::FAILURE;
        }

        if ($this->call('optimize') !== self::SUCCESS) {
            $this->error('Application optimization failed. No completion marker was written. Review forward-only recovery with the host.');
            return self::FAILURE;
        }

        if (file_put_contents(storage_path('installed'), now()->toIso8601String(), LOCK_EX) === false) {
            $this->error('Could not write the private installation marker. No successful completion was recorded.');
            return self::FAILURE;
        }
        @chmod(storage_path('installed'), 0640);

        $this->info('Installation complete. Run `php artisan planner:doctor` to verify the server.');
        if (! $this->option('seed')) {
            $this->warn('No sample data or administrator was created. Seed only after confirming the private production settings.');
        }

        return self::SUCCESS;
    }
}
