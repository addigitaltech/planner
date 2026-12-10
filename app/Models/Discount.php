<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Discount extends Model
{
    protected $table = 'discounts';
    protected $guarded = [];
    public $timestamps = false;
}
