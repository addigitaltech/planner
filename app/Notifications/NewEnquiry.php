<?php
namespace App\Notifications;
use App\Models\Enquiry;
use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
class NewEnquiry extends Notification
{
    public function __construct(public Enquiry $enquiry) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($n): MailMessage
    {
        return (new MailMessage)->subject('New enquiry ' . $this->enquiry->reference)
            ->line($this->enquiry->client->full_name . ' submitted a project request worth ' . Money::format($this->enquiry->estimated_total) . '.')
            ->action('Open in admin', url('/admin/enquiries/' . $this->enquiry->id . '/edit'));
    }
    public function toArray($n): array { return ['title' => 'New enquiry ' . $this->enquiry->reference, 'enquiry_id' => $this->enquiry->id]; }
}
