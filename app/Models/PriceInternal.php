<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PriceInternal extends Model
{
    protected $table = 'price_internal';
    protected $guarded = [];
    public $timestamps = false;
    protected $primaryKey = 'price_version_id';
    public $incrementing = false;
}
