<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Milestone extends Model
{
    protected $table = 'milestones';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['completed_at' => 'datetime'];
}
