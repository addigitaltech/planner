<?php
namespace App\Services;

use App\Models\{Enquiry, Project, Quotation};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuotationService
{
    public function fromEnquiry(Enquiry $e, ?int $userId = null): Quotation
    {
        return DB::transaction(function () use ($e, $userId) {
            $q = Quotation::create(['reference' => 'TMP-' . Str::uuid(), 'enquiry_id' => $e->id, 'status' => 'draft',
                'valid_until' => now()->addDays((int) \App\Models\Setting::get('quote_validity_days', 30)), 'payment_terms' => '60% deposit, 40% on delivery.', 'created_by' => $userId]);
            $q->update(['reference' => sprintf('QT-%d-%04d', now()->year, $q->id)]);
            foreach ($e->items as $i) {  // copied from the immutable snapshot; edits here never alter the enquiry
                $q->items()->create(['description' => $i->name_snapshot, 'quantity' => 1, 'unit_price' => $i->price_snapshot, 'is_custom' => false]);
            }
            foreach ($e->price_snapshot['discounts'] ?? [] as $d) {
                $q->adjustments()->create(['label' => $d['label'], 'type' => 'fixed', 'value' => $d['amount']]);
            }
            $q->recalc();
            $e->update(['status' => 'quotation_prepared']);
            return $q;
        });
    }

    public function respond(Quotation $q, bool $accept): bool
    {
        if (! $q->isOpen()) return false;
        $q->update(['status' => $accept ? 'accepted' : 'rejected', 'responded_at' => now()]);
        $q->enquiry->update(['status' => $accept ? 'approved' : 'rejected']);
        if ($accept) $this->convertToProject($q->refresh());
        return true;
    }

    public function convertToProject(Quotation $q): Project
    {
        abort_unless($q->status === 'accepted', 422, 'Only accepted quotations can become projects.');
        return DB::transaction(function () use ($q) {
            $p = Project::firstOrCreate(['quotation_id' => $q->id], ['name' => ($q->enquiry->client->organisation ?: $q->enquiry->client->full_name) . ' Project', 'contract_value' => $q->total, 'status' => 'planned']);
            if ($p->wasRecentlyCreated) {
                foreach (['Kickoff & requirements', 'Design approval', 'Development', 'Testing & launch'] as $n => $t) $p->milestones()->create(['title' => $t, 'sort_order' => $n]);
                $q->enquiry->update(['status' => 'in_development']);
            }
            return $p;
        });
    }
}
