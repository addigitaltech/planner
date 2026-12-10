<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    use Gated;
    protected static ?string $model = Testimonial::class;
    protected static string $perm = 'settings.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static string|\UnitEnum|null $navigationGroup = 'Website content';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Forms\Components\TextInput::make('author')->required(), Forms\Components\Textarea::make('body')->required()->rows(4), Forms\Components\Toggle::make('is_active')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('author'), Tables\Columns\TextColumn::make('body')->limit(60), Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => TestimonialResource\Pages\ListTestimonials::route('/'), 'create' => TestimonialResource\Pages\CreateTestimonial::route('/create'), 'edit' => TestimonialResource\Pages\EditTestimonial::route('/{record}/edit')];
    }
}
