<?php
namespace App\Support;
use Filament\Forms\Components\TextInput;
class Money
{
    public static function format(int|string|null $kobo): string { return '₦' . number_format(((int) $kobo) / 100); }
    public static function toKobo(float|int|string $naira): int { return (int) round(((float) $naira) * 100); }
    /** Admin form input that shows naira but stores integer kobo. */
    public static function input(string $name): TextInput
    {
        return TextInput::make($name)->numeric()->minValue(0)->prefix('₦')
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => self::toKobo($state ?? 0));
    }
}
