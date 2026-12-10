<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SavedConfiguration extends Model
{
    protected $table = 'saved_configurations';
    protected $guarded = [];
    protected $casts = ['state' => 'array', 'expires_at' => 'datetime'];
}
