<?php
namespace App\Services;

use App\Models\{Payment, Quotation, Setting};
use App\Services\Payments\{Flutterwave, Gateway, Monnify, Paystack};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    /** @return array<string,Gateway> gateways with credentials AND switched on for new checkout in Settings */
    public function available(): array
    {
        $on = Setting::get('payment_gateways', []);
        return collect($this->configured())
            ->filter(fn (Gateway $g) => in_array($g->name(), (array) $on, true))->all();
    }

    public function gateway(string $name): Gateway
    {
        return $this->available()[$name] ?? abort(404, 'Payment method unavailable.');
    }

    /** Credentialed provider needed to verify a callback/webhook for an existing pending payment. */
    public function gatewayForVerification(string $name): Gateway
    {
        return $this->configured()[$name] ?? abort(404, 'Payment provider is not configured.');
    }

    /** @return array<string,Gateway> gateways with the server-side credentials needed for provider API calls */
    private function configured(): array
    {
        return collect(['paystack' => new Paystack, 'flutterwave' => new Flutterwave, 'monnify' => new Monnify])
            ->filter(fn (Gateway $g) => $g->enabled())->all();
    }

    /** Deposit first (settings %), then the remaining balance. Never more than what is outstanding. */
    public function depositFor(Quotation $q): int
    {
        $project = $q->project;
        if (! $project) return 0;
        $paid = $project->paid();
        $outstanding = max(0, $project->contract_value - $paid);
        $target = intdiv($q->total * (int) Setting::get('deposit_percent', config('payments.deposit_percent')), 100);
        return min($outstanding, $paid < $target ? $target - $paid : $outstanding);
    }

    /** Creates a pending payment and returns the gateway checkout URL. */
    public function start(Quotation $q, string $gateway, ?int $amount = null): string
    {
        abort_unless($q->status === 'accepted' && $q->project, 409, 'Quotation is not accepted yet.');
        $amount = $amount ?? $this->depositFor($q);
        abort_if($amount <= 0, 422, 'Nothing left to pay.');
        $g = $this->gateway($gateway);
        $p = Payment::create(['project_id' => $q->project->id, 'amount' => $amount, 'method' => $gateway, 'status' => 'pending',
            'gateway_reference' => 'ADT-PAY-' . $q->project->id . '-' . Str::upper(Str::random(10))]);
        $c = $q->enquiry->client;
        return $g->initialize($p, $c->email, $c->full_name, route('payment.callback', $gateway));
    }

    /** Idempotent: safe to call from the webhook AND the browser callback, any number of times. */
    public function confirm(string $reference): ?Payment
    {
        return DB::transaction(function () use ($reference) {
            $p = Payment::where('gateway_reference', $reference)->lockForUpdate()->first();
            if (! $p || $p->status === 'confirmed') return $p;
            $v = $this->gatewayForVerification($p->method)->verify($reference);   // never trust the webhook body, ask the gateway
            if ($v['paid'] && $v['amount'] >= $p->amount) $p->update(['status' => 'confirmed', 'paid_at' => now()]);
            return $p;
        });
    }
}
