<?php
namespace App\Http\Controllers;
use App\Models\Quotation;
use App\Services\{PaymentService, QuotationService};
class QuotationController
{
    private function find(string $token): Quotation
    {
        return Quotation::where('public_token', $token)->with('items', 'adjustments', 'enquiry.client')->firstOrFail();
    }
    public function show(string $token, PaymentService $pay)
    {
        $q = $this->find($token)->load('project.payments');
        $paid = $q->project?->paid() ?? 0;
        return view('quote', ['q' => $q, 'gateways' => array_keys($pay->available()), 'deposit' => $pay->depositFor($q), 'paid' => $paid]);
    }
    public function respond(string $token, QuotationService $svc)
    {
        $q = $this->find($token);
        $ok = $svc->respond($q, request('decision') === 'accept');
        return back()->with('status', $ok ? 'Thank you — your response has been recorded.' : 'This quotation is no longer open.');
    }
}
