<?php
namespace App\Mail;
use App\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;
class QuotationSent extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    public function __construct(public Quotation $quotation) {}
    public function envelope(): Envelope { return new Envelope(subject: 'Your quotation ' . $this->quotation->reference . ' from AD Digital Tech Agency'); }
    public function content(): Content { return new Content(view: 'emails.quotation'); }
}
