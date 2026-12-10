<?php
namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'Settings';
    protected string $view = 'filament.pages.manage-settings';
    public ?array $data = [];

    public static function canAccess(): bool { return auth()->user()?->can('settings.manage') ?? false; }

    public function mount(): void { $this->form->fill(Setting::all_()); }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            \Filament\Schemas\Components\Section::make('Company')->schema([
                Forms\Components\TextInput::make('company_name')->default('AD Digital Tech Agency'),
                Forms\Components\TextInput::make('company_email')->email(), Forms\Components\TextInput::make('company_phone'),
                Forms\Components\TextInput::make('whatsapp')->helperText('Digits only, international format e.g. 2348012345678'),
                Forms\Components\Textarea::make('company_address')->columnSpanFull(),
            ])->columns(2),
            \Filament\Schemas\Components\Section::make('Landing page')->schema([
                Forms\Components\TextInput::make('hero_title')->columnSpanFull(), Forms\Components\Textarea::make('hero_subtitle')->columnSpanFull(),
            ]),
            \Filament\Schemas\Components\Section::make('Pricing & quotations')->schema([
                Forms\Components\TextInput::make('tax_percent')->numeric()->minValue(0)->maxValue(50)->suffix('%')->default(0)->helperText('VAT added to client estimates. Leave 0 for none.'),
                Forms\Components\TextInput::make('deposit_percent')->numeric()->minValue(1)->maxValue(100)->suffix('%')->default(60),
                Forms\Components\TextInput::make('quote_validity_days')->numeric()->minValue(1)->default(30)->suffix('days'),
                Forms\Components\CheckboxList::make('payment_gateways')->options(['paystack' => 'Paystack', 'flutterwave' => 'Flutterwave', 'monnify' => 'Monnify'])->helperText('A gateway only appears to clients if its keys are also set in .env.'),
            ])->columns(2),
        ]);
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $k => $v) Setting::put($k, $v);
        Notification::make()->title('Settings saved')->success()->send();
    }
}
