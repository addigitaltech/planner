<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Category;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    use Gated;
    protected static ?string $model = Category::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required()->maxLength(150)->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Textarea::make('description')->columnSpanFull(),
            Forms\Components\TextInput::make('icon')->helperText('An emoji or icon name'),
            Forms\Components\FileUpload::make('image_path')->image()->directory('categories')->maxSize(2048),
            Forms\Components\Select::make('pages')->relationship('pages', 'name')->multiple()->preload(),
            Forms\Components\Select::make('features')->relationship('features', 'name')->multiple()->preload(),
            Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\KeyValue::make('seo')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
            Tables\Columns\TextColumn::make('sort_order')->sortable(),
        ])->defaultSort('sort_order')->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => CategoryResource\Pages\ListCategories::route('/'), 'create' => CategoryResource\Pages\CreateCategory::route('/create'), 'edit' => CategoryResource\Pages\EditCategory::route('/{record}/edit')];
    }
}
