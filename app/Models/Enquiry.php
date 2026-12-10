<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Enquiry extends Model
{
    protected $table = 'project_enquiries';
    protected $guarded = [];
    protected $casts = ['price_snapshot' => 'array', 'config_snapshot' => 'array', 'resources' => 'array', 'hosting' => 'array', 'answers' => 'array', 'submitted_at' => 'datetime', 'preferred_date' => 'date'];
    public const STATUSES = ['new' => 'New', 'under_review' => 'Under Review', 'quotation_prepared' => 'Quotation Prepared', 'sent' => 'Sent', 'negotiation' => 'Negotiation', 'approved' => 'Approved', 'in_development' => 'In Development', 'completed' => 'Completed', 'rejected' => 'Rejected'];
    public function client() { return $this->belongsTo(Client::class); }
    public function items() { return $this->hasMany(EnquiryItem::class, 'enquiry_id'); }
    public function quotations() { return $this->hasMany(Quotation::class, 'enquiry_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
}
