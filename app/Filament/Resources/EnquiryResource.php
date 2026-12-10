<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Enquiry;
use App\Services\QuotationService;
use App\Support\Money;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class EnquiryResource extends Resource
{
    use Gated;
    protected static ?string $model = Enquiry::class;
    protected static string $perm = 'enquiries.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    public static function canCreate(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Placeholder::make('client')->content(fn (?Enquiry $r) => $r ? new HtmlString(e($r->client->full_name) . ' · ' . e($r->client->email) . ' · ' . e($r->client->phone) . '<br>' . e($r->client->organisation ?? '') . ' ' . e($r->client->city . ', ' . $r->client->state)) : '')->columnSpanFull(),
            Forms\Components\Placeholder::make('items')->label('Selected items (immutable snapshot)')->content(fn (?Enquiry $r) => $r ? new HtmlString(collect($r->items)->map(fn ($i) => e($i->name_snapshot) . ' — ' . Money::format($i->price_snapshot) . ' <small>(' . e($i->origin) . ')</small>')->join('<br>') . '<br><b>Estimated total: ' . Money::format($r->estimated_total) . '</b>') : '')->columnSpanFull(),
            Forms\Components\Placeholder::make('brief')->label('Client brief')->content(fn (?Enquiry $r) => $r ? "Budget: {$r->budget_range} · Timeline: {$r->timeline} · Design: {$r->design_style}\n{$r->description}" : '')->columnSpanFull(),
            Forms\Components\Placeholder::make('answers')->label('Questionnaire answers')->content(fn (?Enquiry $r) => $r ? new HtmlString(collect($r->answers ?? [])->map(function ($a) {
                $v = $a['type'] === 'file' && $a['answer'] ? '<a class="underline" target="_blank" href="' . e(route('enquiry.upload', base64_encode($a['answer']))) . '">Download file</a>' : e(is_array($a['answer']) ? implode(', ', $a['answer']) : (string) $a['answer']);
                return '<b>' . e($a['question']) . '</b>: ' . $v;
            })->join('<br>') ?: 'None') : '')->columnSpanFull(),
            Forms\Components\Select::make('status')->options(Enquiry::STATUSES)->required(),
            Forms\Components\Select::make('assigned_to')->relationship('assignee', 'name')->searchable()->preload(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('reference')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('client.full_name')->searchable()->label('Client'),
            Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($s) => Enquiry::STATUSES[$s] ?? $s),
            Tables\Columns\TextColumn::make('estimated_total')->formatStateUsing(fn ($s) => Money::format($s))->sortable(),
            Tables\Columns\TextColumn::make('submitted_at')->dateTime()->sortable(),
        ])->defaultSort('submitted_at', 'desc')->filters([Tables\Filters\SelectFilter::make('status')->options(Enquiry::STATUSES)])
        ->recordActions([
            \Filament\Actions\EditAction::make(),
            \Filament\Actions\Action::make('quote')->label('Prepare quotation')->icon('heroicon-o-document-plus')
                ->visible(fn () => auth()->user()?->can('quotations.manage'))->requiresConfirmation()
                ->action(function (Enquiry $r) {
                    $q = app(QuotationService::class)->fromEnquiry($r, auth()->id());
                    Notification::make()->title("Quotation {$q->reference} created")->success()->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => EnquiryResource\Pages\ListEnquiries::route('/'), 'edit' => EnquiryResource\Pages\EditEnquiry::route('/{record}/edit')];
    }
}
