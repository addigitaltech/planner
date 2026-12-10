<?php
namespace App\Http\Controllers;
use App\Models\{Enquiry, Quotation};
use Barryvdh\DomPDF\Facade\Pdf;
class PdfController
{
    public function enquiry(string $reference)
    {
        $e = Enquiry::where('reference', $reference)->with('client', 'items')->firstOrFail();
        return Pdf::loadView('pdf.enquiry', ['e' => $e])->download($reference . '.pdf');
    }
    public function quotation(Quotation $quotation)   // admin-only route (auth + permission)
    {
        $quotation->load('items', 'adjustments', 'enquiry.client');
        return Pdf::loadView('pdf.quotation', ['q' => $quotation])->download($quotation->reference . '.pdf');
    }
}
