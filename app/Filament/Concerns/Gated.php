<?php
namespace App\Filament\Concerns;
/** Hides a resource unless the user holds the permission named in static::$perm. */
trait Gated
{
    public static function canViewAny(): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canEdit($record): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canDelete($record): bool { return auth()->user()?->can(static::$perm) ?? false; }
}
