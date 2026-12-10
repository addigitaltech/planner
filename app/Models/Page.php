<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Page extends Model
{
    protected $table = 'website_pages';
    protected $guarded = [];

    public function categories() { return $this->belongsToMany(Category::class, 'category_pages', 'page_id', 'category_id'); }
}
