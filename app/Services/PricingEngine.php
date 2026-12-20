<?php
namespace App\Services;

use App\Models\{Discount, Package, PriceVersion};
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for prices. Takes ONLY ids (never client-supplied prices).
 * Returns integer kobo. Never reads price_internal, so internal costs cannot leak.
 */
class PricingEngine
{
    private const TABLES = ['category' => 'project_categories', 'page' => 'website_pages', 'feature' => 'features', 'hosting' => 'hosting_options'];
    private const SOFT = ['category', 'feature'];

    /** @param array{categories?:int[],pages?:int[],features?:int[],hosting?:int[],quantities?:array<string,int>} $sel */
    public function quote(array $sel): array
    {
        $groups = ['category' => 'categories', 'page' => 'pages', 'feature' => 'features', 'hosting' => 'hosting'];
        $prices = PriceVersion::current()->orderBy('effective_from')->get()->keyBy(fn ($p) => $p->item_type . ':' . $p->item_id); // latest wins
        $lines = []; $rejected = [];
        foreach ($groups as $type => $key) {
            $ids = array_values(array_unique(array_map('intval', $sel[$key] ?? [])));
            if (! $ids) continue;
            $q = DB::table(self::TABLES[$type])->whereIn('id', $ids);
            if ($type !== 'category') $q->where('is_active', true); else $q->where('is_active', true)->whereNull('deleted_at');
            if ($type === 'feature') $q->whereNull('deleted_at');
            $found = $q->pluck('name', 'id');
            foreach ($ids as $id) {
                if (! isset($found[$id])) { $rejected[] = "$type:$id"; continue; }
                $p = $prices->get("$type:$id");
                $qty = max(1, (int) ($sel['quantities']["$type:$id"] ?? 1));
                $method = $p?->method ?? 'custom';
                $unit = in_array($method, ['free', 'custom'], true) ? 0 : (int) ($p->amount ?? 0);
                $amount = $method === 'per_unit' ? $unit * $qty : $unit;
                $lines[] = ['type' => $type, 'id' => $id, 'name' => $found[$id], 'method' => $method, 'amount' => $amount,
                    'max' => $method === 'range' ? (int) $p->amount_max : $amount, 'recurring' => (bool) ($p->is_recurring ?? false),
                    'custom' => $method === 'custom', 'quantity' => $qty];
            }
        }
        $lines = collect($lines);
        $oneTime = $lines->where('type', '!=', 'hosting')->where('recurring', false);
        $subtotal = (int) $oneTime->sum('amount');
        $hostOnce = (int) $lines->where('type', 'hosting')->where('recurring', false)->sum('amount');
        $recurring = (int) $lines->where('recurring', true)->sum('amount');

        $discounts = []; $used = [];
        foreach (Package::where('is_active', true)->get() as $pkg) { // package pricing: bundle price replaces the sum of its items
            $items = DB::table('package_items')->where('package_id', $pkg->id)->get()->map(fn ($i) => $i->item_type . ':' . $i->item_id);
            if ($items->isEmpty() || $items->intersect($used)->isNotEmpty()) continue;
            $inSel = $lines->filter(fn ($l) => $items->contains($l['type'] . ':' . $l['id']));
            if ($inSel->count() !== $items->count()) continue;
            $saving = (int) $inSel->sum('amount') - (int) $pkg->price;
            if ($saving > 0) { $discounts[] = ['label' => "Package: {$pkg->name}", 'amount' => $saving]; $used = array_merge($used, $items->all()); }
        }
        $count = $lines->whereIn('type', ['page', 'feature'])->count();
        $afterPkg = $subtotal - array_sum(array_column($discounts, 'amount'));
        $best = null;
        foreach (Discount::where('is_active', true)->get() as $d) {  // best single generic discount, no stacking of generic ones
            if (($d->min_items && $count < $d->min_items) || ($d->starts_at && now()->lt($d->starts_at)) || ($d->ends_at && now()->gt($d->ends_at))) continue;
            $amt = $d->type === 'percent'
                ? (int) round($afterPkg * min($d->value, 100) / 100)
                : min(max(0, $afterPkg), (int) $d->value);
            if (! $best || $amt > $best['amount']) $best = ['label' => $d->name, 'amount' => $amt];
        }
        if ($best && $best['amount'] > 0) $discounts[] = $best;
        $discountTotal = min($subtotal, (int) array_sum(array_column($discounts, 'amount')));

        $taxable = $subtotal - $discountTotal + $hostOnce;
        $rate = (float) \App\Models\Setting::get('tax_percent', 0);
        $tax = (int) round($taxable * $rate / 100);
        return [
            'currency' => 'NGN', 'tax_percent' => $rate, 'tax' => $tax, 'lines' => $lines->values()->all(), 'rejected' => $rejected,
            'subtotal' => $subtotal, 'discounts' => $discounts, 'discount_total' => $discountTotal,
            'hosting_one_time' => $hostOnce, 'recurring_total' => $recurring,
            'total' => $taxable + $tax,
            'total_max' => $taxable + $tax + (int) $lines->where('method', 'range')->sum(fn ($l) => $l['max'] - $l['amount']),
            'has_custom' => $lines->contains('custom', true),
        ];
    }
}
