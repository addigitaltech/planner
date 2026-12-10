<?php
namespace App\Console\Commands;

use App\Models\Quotation;
use Illuminate\Console\Command;

class ExpireQuotations extends Command
{
    protected $signature = 'planner:expire-quotations';
    protected $description = 'Mark sent quotations past their validity date as expired';

    public function handle(): int
    {
        $n = Quotation::where('status', 'sent')->whereDate('valid_until', '<', today())->update(['status' => 'expired']);
        $this->info("Expired $n quotation(s).");
        return self::SUCCESS;
    }
}
