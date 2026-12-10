<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Dependency extends Model
{
    protected $table = 'feature_dependencies';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['is_active' => 'boolean'];
}
