<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\Project;
use App\Support\Money;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProjectResource extends Resource
{
    use Gated;
    protected static ?string $model = Project::class;
    protected static string $perm = 'projects.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';
    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';

    public static function canCreate(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\Select::make('status')->options(['planned' => 'Planned', 'in_development' => 'In development', 'on_hold' => 'On hold', 'delivered' => 'Delivered', 'completed' => 'Completed'])->required(),
            Forms\Components\DatePicker::make('starts_on'), Forms\Components\DatePicker::make('due_on'),
            Forms\Components\Select::make('staff')->relationship('staff', 'name')->multiple()->preload()->columnSpanFull(),
            Forms\Components\Repeater::make('milestones')->relationship()->schema([
                Forms\Components\TextInput::make('title')->required(), Forms\Components\DatePicker::make('due_on'),
                Forms\Components\DateTimePicker::make('completed_at')->label('Completed at'),
            ])->columns(3)->orderColumn('sort_order')->columnSpanFull(),
            // Financial records: only roles holding finance.manage (Accountant, Super Admin) see or edit payments.
            Forms\Components\Repeater::make('payments')->relationship()->schema([
                Money::input('amount')->required(),
                Forms\Components\Select::make('method')->options(['paystack' => 'Paystack', 'flutterwave' => 'Flutterwave', 'monnify' => 'Monnify', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash'])->required(),
                Forms\Components\Select::make('status')->options(['pending' => 'Pending', 'confirmed' => 'Confirmed', 'failed' => 'Failed', 'refunded' => 'Refunded'])->default('confirmed'),
                Forms\Components\TextInput::make('gateway_reference')->unique(ignoreRecord: true),
                Forms\Components\DateTimePicker::make('paid_at')->default(now()),
            ])->columns(3)->columnSpanFull()->visible(fn () => auth()->user()?->can('finance.manage')),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('status')->badge(),
            Tables\Columns\TextColumn::make('progress')->state(fn (Project $r) => $r->progress() . '%'),
            Tables\Columns\TextColumn::make('contract_value')->formatStateUsing(fn ($s) => Money::format($s))
                ->visible(fn () => auth()->user()?->can('finance.manage')),
        ])->recordActions([\Filament\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ProjectResource\Pages\ListProjects::route('/'), 'edit' => ProjectResource\Pages\EditProject::route('/{record}/edit')];
    }
}
