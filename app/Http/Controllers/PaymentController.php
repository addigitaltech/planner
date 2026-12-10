<?php
namespace App\Http\Controllers;

use App\Models\{Payment, Quotation};
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController
{
    public function start(Request $request, string $token, PaymentService $svc)
    {
        $request->validate(['gateway' => 'required|string']);
        $q = Quotation::where('public_token', $token)->with('project', 'enquiry.client')->firstOrFail();
        try {
            return redirect()->away($svc->start($q, $request->input('gateway')));
        } catch (\Illuminate\Http\Client\RequestException $e) {
            report($e);
            return back()->with('error', 'The payment provider could not be reached. Please try again or choose another method.');
        }
    }

    public function callback(Request $request, string $gateway, PaymentService $svc)
    {
        $g = $svc->gatewayForVerification($gateway);
        $ref = $g->referenceFromCallback($request);
        $p = $ref ? $svc->confirm($ref) : null;
        abort_unless($p, 404);
        $q = $p->project->quotation;
        return redirect()->route('quote.show', $q->public_token)->with($p->status === 'confirmed' ? 'status' : 'error',
            $p->status === 'confirmed' ? 'Payment received — thank you!' : 'We have not received confirmation yet. If you were charged, it will update shortly.');
    }

    public function webhook(Request $request, string $gateway, PaymentService $svc)
    {
        $g = $svc->gatewayForVerification($gateway);
        abort_unless($g->validSignature($request), 401);
        if ($ref = $g->referenceFromWebhook($request->json()->all())) $svc->confirm($ref);
        return response()->json(['ok' => true]);
    }
}
