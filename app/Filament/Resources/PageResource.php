<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Page;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use Gated;
    protected static ?string $model = Page::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';
    protected static ?string $navigationLabel = 'Website pages';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('purpose'),
            Forms\Components\Textarea::make('explanation')->columnSpanFull(),
            Forms\Components\Select::make('categories')->relationship('categories', 'name')->multiple()->preload()->helperText('Mark a page required per category via the dependency rules or category pivot.'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('name')->searchable(), Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => PageResource\Pages\ListPages::route('/'), 'create' => PageResource\Pages\CreatePage::route('/create'), 'edit' => PageResource\Pages\EditPage::route('/{record}/edit')];
    }
}
