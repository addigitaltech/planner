<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\HostingOption;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HostingResource extends Resource
{
    use Gated;
    protected static ?string $model = HostingOption::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';
    protected static ?string $navigationLabel = 'Hosting options';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Forms\Components\TextInput::make('name')->required(), Forms\Components\Textarea::make('description'), Forms\Components\Toggle::make('is_active')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('name'), Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => HostingResource\Pages\ListHostingOptions::route('/'), 'create' => HostingResource\Pages\CreateHosting::route('/create'), 'edit' => HostingResource\Pages\EditHosting::route('/{record}/edit')];
    }
}
