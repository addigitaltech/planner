<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Question;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuestionResource extends Resource
{
    use Gated;
    protected static ?string $model = Question::class;
    protected static string $perm = 'catalogue.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';
    protected static ?string $navigationLabel = 'Questions';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('label')->required()->columnSpanFull(),
            Forms\Components\Select::make('category_id')->relationship('category', 'name')->placeholder('All project types')->helperText('Leave empty to ask every client.'),
            Forms\Components\Select::make('type')->required()->live()->options(['text' => 'Text', 'textarea' => 'Long text', 'single' => 'Single choice', 'multi' => 'Multiple choice', 'yesno' => 'Yes / No', 'number' => 'Number', 'date' => 'Date', 'dropdown' => 'Dropdown', 'file' => 'File upload']),
            Forms\Components\TagsInput::make('options')->visible(fn (Get $get) => in_array($get('type'), ['single', 'multi', 'dropdown']))->columnSpanFull(),
            \Filament\Schemas\Components\Fieldset::make('Only show this question when…')->schema([
                Forms\Components\Select::make('show_if.question_id')->label('Another question')->options(fn () => Question::orderBy('label')->pluck('label', 'id'))->searchable(),
                Forms\Components\TextInput::make('show_if.equals')->label('…is answered with'),
            ]),
            Forms\Components\Toggle::make('is_required'),
            Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('label')->searchable()->wrap(), Tables\Columns\TextColumn::make('category.name')->placeholder('All'), Tables\Columns\TextColumn::make('type')->badge(), Tables\Columns\IconColumn::make('is_required')->boolean()])
            ->defaultSort('sort_order')->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => QuestionResource\Pages\ListQuestions::route('/'), 'create' => QuestionResource\Pages\CreateQuestion::route('/create'), 'edit' => QuestionResource\Pages\EditQuestion::route('/{record}/edit')];
    }
}
