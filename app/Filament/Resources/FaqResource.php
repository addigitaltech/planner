<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Faq;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use Gated;
    protected static ?string $model = Faq::class;
    protected static string $perm = 'settings.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static string|\UnitEnum|null $navigationGroup = 'Website content';
    protected static ?string $navigationLabel = 'FAQs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Forms\Components\TextInput::make('question')->required(), Forms\Components\Textarea::make('answer')->required()->rows(4),
            Forms\Components\TextInput::make('sort_order')->numeric()->default(0), Forms\Components\Toggle::make('is_active')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('question')->wrap(), Tables\Columns\IconColumn::make('is_active')->boolean()])->defaultSort('sort_order')->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => FaqResource\Pages\ListFaqs::route('/'), 'create' => FaqResource\Pages\CreateFaq::route('/create'), 'edit' => FaqResource\Pages\EditFaq::route('/{record}/edit')];
    }
}
