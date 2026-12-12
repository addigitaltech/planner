<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    use Gated;
    protected static ?string $model = Role::class;
    protected static string $perm = 'settings.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'Roles & permissions';

    public static function canDelete($record): bool
    {
        return $record->name !== 'Super Admin'
            && (auth()->user()?->can(static::$perm) ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required()->unique(ignoreRecord: true)->disabled(fn (?Role $record) => $record?->name === 'Super Admin'),
            Forms\Components\CheckboxList::make('permissions')->relationship('permissions', 'name')->columns(2)
                ->helperText('pricing.internal.view exposes internal costs; finance.manage exposes payments. Grant sparingly.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('name'), Tables\Columns\TextColumn::make('permissions.name')->badge()->limitList(4)])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => RoleResource\Pages\ListRoles::route('/'), 'create' => RoleResource\Pages\CreateRole::route('/create'), 'edit' => RoleResource\Pages\EditRole::route('/{record}/edit')];
    }
}
