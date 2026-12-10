<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PriceVersion extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['is_recurring' => 'boolean', 'effective_from' => 'datetime', 'effective_to' => 'datetime'];
    public function internal() { return $this->hasOne(PriceInternal::class, 'price_version_id'); }
    public function scopeCurrent($q)
    {
        return $q->where('effective_from', '<=', now())->where(fn ($w) => $w->whereNull('effective_to')->orWhere('effective_to', '>', now()));
    }
}
