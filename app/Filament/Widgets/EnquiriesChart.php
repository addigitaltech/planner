<?php
namespace App\Filament\Widgets;

use App\Models\Enquiry;
use Filament\Widgets\ChartWidget;

class EnquiriesChart extends ChartWidget
{
    protected ?string $heading = 'Enquiries (last 6 months)';

    protected function getData(): array
    {
        $labels = []; $data = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $labels[] = $m->format('M');
            $data[] = Enquiry::whereYear('submitted_at', $m->year)->whereMonth('submitted_at', $m->month)->count();
        }
        return ['datasets' => [['label' => 'Enquiries', 'data' => $data]], 'labels' => $labels];
    }

    protected function getType(): string { return 'bar'; }
}
