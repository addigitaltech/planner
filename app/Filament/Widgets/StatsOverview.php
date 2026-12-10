<?php
namespace App\Filament\Widgets;

use App\Models\{Enquiry, Payment, Project, Quotation, SavedConfiguration};
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $stats = [
            Stat::make('Total enquiries', Enquiry::count()),
            Stat::make('New enquiries', Enquiry::where('status', 'new')->count()),
            Stat::make('Pending quotations', Quotation::whereIn('status', ['draft', 'sent'])->count()),
            Stat::make('Accepted quotations', Quotation::where('status', 'accepted')->count()),
            Stat::make('Active projects', Project::whereIn('status', ['planned', 'in_development'])->count()),
            Stat::make('Conversion rate', (Enquiry::count() ? round(Quotation::where('status', 'accepted')->count() / Enquiry::count() * 100) : 0) . '%'),
            Stat::make('Saved (unfinished) configurations', SavedConfiguration::where('expires_at', '>', now())->count()),
            Stat::make('Completed projects', Project::where('status', 'completed')->count()),
        ];
        if (auth()->user()?->can('finance.manage')) {
            $rev = (int) Payment::where('status', 'confirmed')->sum('amount');
            $stats[] = Stat::make('Revenue received', Money::format($rev));
            $stats[] = Stat::make('Outstanding', Money::format((int) Project::sum('contract_value') - $rev));
        }
        return $stats;
    }
}
