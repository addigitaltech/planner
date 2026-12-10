<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Category extends Model
{
    use SoftDeletes;
    protected $table = 'project_categories';
    protected $guarded = [];
    protected $casts = ['seo' => 'array', 'is_active' => 'boolean'];
    public function pages() { return $this->belongsToMany(Page::class, 'category_pages', 'category_id', 'page_id')->withPivot('is_required', 'sort_order'); }
    public function features() { return $this->belongsToMany(Feature::class, 'category_features', 'category_id', 'feature_id'); }
}
