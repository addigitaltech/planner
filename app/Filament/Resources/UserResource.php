<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\User;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    use Gated;
    protected static ?string $model = User::class;
    protected static string $perm = 'settings.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'Staff & users';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('password')->password()->revealable()->minLength(10)
                ->required(fn ($operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => Hash::make($state)),
            Forms\Components\Select::make('roles')->relationship('roles', 'name')->multiple()->preload(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('name')->searchable(), Tables\Columns\TextColumn::make('email'), Tables\Columns\TextColumn::make('roles.name')->badge(), Tables\Columns\IconColumn::make('is_active')->boolean()])
            ->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => UserResource\Pages\ListUsers::route('/'), 'create' => UserResource\Pages\CreateUser::route('/create'), 'edit' => UserResource\Pages\EditUser::route('/{record}/edit')];
    }
}
