<?php

namespace App\Http\Controllers;

/**
 * The legacy web installer is intentionally disabled.
 * Production setup must use reviewed CLI commands on an isolated database.
 */
class SetupController
{
    public function __invoke(string $token): never
    {
        abort(404);
    }
}
