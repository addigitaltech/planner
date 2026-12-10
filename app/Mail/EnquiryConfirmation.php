<?php
namespace App\Mail;
use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;
class EnquiryConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    public function __construct(public Enquiry $enquiry) {}
    public function envelope(): Envelope { return new Envelope(subject: 'We received your project request ' . $this->enquiry->reference); }
    public function content(): Content { return new Content(view: 'emails.confirmation'); }
}
