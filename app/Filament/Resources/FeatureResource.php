<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Feature;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FeatureResource extends Resource
{
    use Gated;
    protected static ?string $model = Feature::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required()->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('feature_category_id')->label('Group')->relationship('group', 'name')->required()
                ->createOptionForm([Forms\Components\TextInput::make('name')->required()]),
            Forms\Components\TextInput::make('icon'),
            Forms\Components\TextInput::make('short_description')->columnSpanFull(),
            Forms\Components\Textarea::make('detailed_explanation')->rows(4)->columnSpanFull(),
            Forms\Components\Textarea::make('how_it_works')->rows(3)->columnSpanFull(),
            Forms\Components\TagsInput::make('benefits'),
            Forms\Components\TagsInput::make('included_functions'),
            Forms\Components\Textarea::make('requirements'),
            Forms\Components\FileUpload::make('image_path')->image()->directory('features')->maxSize(2048),
            Forms\Components\Select::make('categories')->relationship('categories', 'name')->multiple()->preload(),
            Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('group.name')->badge(),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
        ])->filters([Tables\Filters\TernaryFilter::make('is_active')])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => FeatureResource\Pages\ListFeatures::route('/'), 'create' => FeatureResource\Pages\CreateFeature::route('/create'), 'edit' => FeatureResource\Pages\EditFeature::route('/{record}/edit')];
    }
}
