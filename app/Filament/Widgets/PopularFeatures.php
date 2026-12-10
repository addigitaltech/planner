<?php
namespace App\Filament\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use App\Models\EnquiryItem;

class PopularFeatures extends TableWidget
{
    protected static ?string $heading = 'Most selected features';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->query(fn (): Builder => EnquiryItem::query()->selectRaw('MIN(id) as id, name_snapshot, COUNT(*) as times')->where('item_type', 'feature')->groupBy('name_snapshot')->orderByDesc('times')->limit(8))
            ->columns([Tables\Columns\TextColumn::make('name_snapshot')->label('Feature'), Tables\Columns\TextColumn::make('times')->label('Selections')])->paginated(false);
    }
}
