<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\PriceVersion;
use App\Support\{Catalogue, Money};
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PriceResource extends Resource
{
    use Gated;
    protected static ?string $model = PriceVersion::class;
    protected static string $perm = 'pricing.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Pricing';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('item_type')->options(['category' => 'Category', 'page' => 'Page', 'feature' => 'Feature', 'hosting' => 'Hosting'])->required()->live(),
            Forms\Components\Select::make('item_id')->label('Item')->options(fn (Get $get) => Catalogue::options($get('item_type')))->searchable()->required(),
            Forms\Components\Select::make('method')->options(['fixed' => 'Fixed', 'starting' => 'Starting from', 'range' => 'Range', 'custom' => 'Custom quotation', 'free' => 'Free', 'per_unit' => 'Per unit'])->required()->live(),
            Money::input('amount')->required()->visible(fn (Get $get) => ! in_array($get('method'), ['free', 'custom'])),
            Money::input('amount_max')->visible(fn (Get $get) => $get('method') === 'range'),
            Forms\Components\TextInput::make('unit_label')->visible(fn (Get $get) => $get('method') === 'per_unit'),
            Forms\Components\Toggle::make('is_recurring')->label('Recurring (yearly)'),
            Forms\Components\DateTimePicker::make('effective_from')->default(now()),
            // Internal pricing: separate table, only users with the permission ever see or load it.
            \Filament\Schemas\Components\Group::make()->relationship('internal')->schema([
                Money::input('internal_cost')->label('Internal cost 🔒'), Money::input('floor_price')->label('Lowest acceptable price 🔒'),
            ])->visible(fn () => auth()->user()?->can('pricing.internal.view'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('item')->state(fn (PriceVersion $r) => Catalogue::label($r->item_type, $r->item_id))->label('Item'),
            Tables\Columns\TextColumn::make('item_type')->badge(),
            Tables\Columns\TextColumn::make('method'),
            Tables\Columns\TextColumn::make('amount')->formatStateUsing(fn ($s) => Money::format($s)),
            Tables\Columns\TextColumn::make('effective_from')->dateTime()->sortable(),
        ])->defaultSort('effective_from', 'desc')->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => PriceResource\Pages\ListPrices::route('/'), 'create' => PriceResource\Pages\CreatePrice::route('/create'), 'edit' => PriceResource\Pages\EditPrice::route('/{record}/edit')];
    }
}
