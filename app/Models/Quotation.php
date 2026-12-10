<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Quotation extends Model
{
    protected $guarded = [];
    protected $casts = ['valid_until' => 'date', 'sent_at' => 'datetime', 'responded_at' => 'datetime'];
    public function enquiry() { return $this->belongsTo(Enquiry::class, 'enquiry_id'); }
    public function items() { return $this->hasMany(QuotationItem::class); }
    public function adjustments() { return $this->hasMany(QuotationAdjustment::class); }
    public function project() { return $this->hasOne(Project::class); }
    public function isOpen(): bool { return $this->status === 'sent' && (! $this->valid_until || $this->valid_until->endOfDay()->isFuture()); }
    /** Totals live on the quotation only; the client's original enquiry snapshot is never touched. */
    public function recalc(): void
    {
        $this->load('items', 'adjustments');
        $sub = (int) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
        $disc = 0;
        foreach ($this->adjustments as $a) {
            $disc += $a->type === 'percent' ? (int) round($sub * min($a->value, 100) / 100) : (int) $a->value;
        }
        $disc = min($disc, $sub);
        $this->update(['subtotal' => $sub, 'discount_total' => $disc, 'total' => $sub - $disc]);
    }
}
