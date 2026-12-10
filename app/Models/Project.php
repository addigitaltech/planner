<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Project extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_on' => 'date', 'due_on' => 'date'];
    public function quotation() { return $this->belongsTo(Quotation::class); }
    public function milestones() { return $this->hasMany(Milestone::class)->orderBy('sort_order'); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function staff() { return $this->belongsToMany(User::class, 'project_staff'); }
    public function progress(): int { $m = $this->milestones; return $m->count() ? (int) round($m->whereNotNull('completed_at')->count() / $m->count() * 100) : 0; }
    public function paid(): int { return (int) $this->payments()->where('status', 'confirmed')->sum('amount'); }
}
