<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Question extends Model
{
    protected $table = 'questions';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['options' => 'array', 'show_if' => 'array', 'is_required' => 'boolean'];
    public function category() { return $this->belongsTo(Category::class); }
}
