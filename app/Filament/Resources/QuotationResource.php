<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Mail\QuotationSent;
use App\Models\Quotation;
use App\Services\QuotationService;
use App\Support\Money;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class QuotationResource extends Resource
{
    use Gated;
    protected static ?string $model = Quotation::class;
    protected static string $perm = 'quotations.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    public static function canCreate(): bool { return false; }

    public static function canEdit(Model $record): bool
    {
        // An accepted quotation is the source of the project's contract value.
        return $record->status !== 'accepted' && (auth()->user()?->can(static::$perm) ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('reference')->disabled(),
            Forms\Components\DatePicker::make('valid_until'),
            Forms\Components\Textarea::make('payment_terms')->columnSpanFull(),
            Forms\Components\Repeater::make('items')->relationship()->schema([
                Forms\Components\TextInput::make('description')->required()->columnSpan(2),
                Forms\Components\TextInput::make('quantity')->numeric()->minValue(1)->default(1)->required(),
                Money::input('unit_price')->required(),
                Forms\Components\Toggle::make('is_custom')->label('Custom item'),
            ])->columns(5)->columnSpanFull()->addActionLabel('Add item'),
            Forms\Components\Repeater::make('adjustments')->relationship()->label('Discounts')->schema([
                Forms\Components\TextInput::make('label')->required(),
                Forms\Components\Select::make('type')->options(['percent' => 'Percent', 'fixed' => 'Fixed (₦)'])->required(),
                Forms\Components\TextInput::make('value')->numeric()->required()->helperText('Percent: 0-100. Fixed: enter kobo.'),
            ])->columns(3)->columnSpanFull()->addActionLabel('Add discount'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('reference')->searchable(),
            Tables\Columns\TextColumn::make('enquiry.client.full_name')->label('Client'),
            Tables\Columns\TextColumn::make('status')->badge(),
            Tables\Columns\TextColumn::make('total')->formatStateUsing(fn ($s) => Money::format($s)),
            Tables\Columns\TextColumn::make('valid_until')->date(),
        ])->recordActions([
            \Filament\Actions\EditAction::make(),
            \Filament\Actions\Action::make('send')->icon('heroicon-o-paper-airplane')->visible(fn (Quotation $r) => in_array($r->status, ['draft', 'sent']))->requiresConfirmation()
                ->action(function (Quotation $r) {
                    $r->recalc();
                    $r->update(['status' => 'sent', 'sent_at' => now(), 'public_token' => $r->public_token ?: Str::random(64)]);
                    $r->enquiry->update(['status' => 'sent']);
                    Mail::to($r->enquiry->client->email)->queue(new QuotationSent($r));
                    Notification::make()->title('Quotation sent')->success()->send();
                }),
            \Filament\Actions\Action::make('pdf')->icon('heroicon-o-arrow-down-tray')->url(fn (Quotation $r) => route('quotation.pdf', $r))->openUrlInNewTab(),
            \Filament\Actions\Action::make('project')->label('Convert to project')->icon('heroicon-o-rocket-launch')->visible(fn (Quotation $r) => $r->status === 'accepted' && ! $r->project)
                ->action(function (Quotation $r) { app(QuotationService::class)->convertToProject($r); Notification::make()->title('Project created')->success()->send(); }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => QuotationResource\Pages\ListQuotations::route('/'), 'edit' => QuotationResource\Pages\EditQuotation::route('/{record}/edit')];
    }
}
