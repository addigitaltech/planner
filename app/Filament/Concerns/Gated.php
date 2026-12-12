<?php
namespace App\Filament\Concerns;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
/** Hides a resource unless the user holds the permission named in static::$perm. */
trait Gated
{
    public static function canViewAny(): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canEdit($record): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canDelete($record): bool { return auth()->user()?->can(static::$perm) ?? false; }
    public static function canDeleteAny(): bool { return auth()->user()?->can(static::$perm) ?? false; }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::canDelete($record) ? Response::allow() : Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return static::canDeleteAny() ? Response::allow() : Response::deny();
    }
}
