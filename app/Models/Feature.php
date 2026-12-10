<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Feature extends Model
{
    use SoftDeletes;
    protected $guarded = [];
    protected $casts = ['benefits' => 'array', 'included_functions' => 'array', 'is_active' => 'boolean'];
    public function group() { return $this->belongsTo(FeatureCategory::class, 'feature_category_id'); }
    public function categories() { return $this->belongsToMany(Category::class, 'category_features', 'feature_id', 'category_id'); }
}
