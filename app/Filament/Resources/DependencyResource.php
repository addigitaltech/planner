<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Dependency;
use App\Services\DependencyEngine;
use App\Support\Catalogue;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DependencyResource extends Resource
{
    use Gated;
    protected static ?string $model = Dependency::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    public static function form(Schema $schema): Schema
    {
        $types = ['category' => 'Category', 'page' => 'Page', 'feature' => 'Feature'];
        return $schema->components([
            Forms\Components\Select::make('parent_type')->label('IF this is selected…')->options($types)->required()->live(),
            Forms\Components\Select::make('parent_id')->label('Item')->options(fn (Get $get) => Catalogue::options($get('parent_type')))->searchable()->required(),
            Forms\Components\Select::make('rule')->label('THEN')->required()->options([
                'auto_select' => 'Auto-select', 'mandatory' => 'Require (cannot be removed)', 'recommend' => 'Recommend', 'optional' => 'Offer as optional',
                'alternative' => 'Offer as alternative', 'exclusive' => 'Cannot be combined with']),
            Forms\Components\Select::make('child_type')->options(['page' => 'Page', 'feature' => 'Feature'])->required()->live(),
            Forms\Components\Select::make('child_id')->label('Item')->options(fn (Get $get) => Catalogue::options($get('child_type')))->searchable()->required()
                ->rules([fn (Get $get, ?Dependency $record) => function (string $attr, $value, \Closure $fail) use ($get, $record) {
                    $engine = app(DependencyEngine::class);
                    $parent = $get('parent_type') . ':' . $get('parent_id'); $child = $get('child_type') . ':' . $value;
                    if ($parent === $child) { $fail('An item cannot depend on itself.'); return; }
                    if (in_array($get('rule'), ['auto_select', 'mandatory'], true) && $engine->wouldCreateCycle($parent, $child, $record?->id)) {
                        $fail('This rule would create a circular dependency.');
                    }
                }]),
            Forms\Components\Select::make('on_parent_removed')->options(['ask' => 'Ask the client', 'cascade' => 'Remove with parent', 'keep' => 'Keep selected'])->default('ask')->required(),
            Forms\Components\TextInput::make('reason')->helperText('Shown to the client to explain the recommendation.')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('parent')->label('If')->state(fn (Dependency $r) => Catalogue::label($r->parent_type, $r->parent_id) . " ({$r->parent_type})"),
            Tables\Columns\TextColumn::make('rule')->badge(),
            Tables\Columns\TextColumn::make('child')->label('Then')->state(fn (Dependency $r) => Catalogue::label($r->child_type, $r->child_id) . " ({$r->child_type})"),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
        ])->recordActions([\Filament\Actions\EditAction::make(), \Filament\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => DependencyResource\Pages\ListDependencies::route('/'), 'create' => DependencyResource\Pages\CreateDependency::route('/create'), 'edit' => DependencyResource\Pages\EditDependency::route('/{record}/edit')];
    }
}
