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
        $pendingPayment = $project->payments()->where('status', 'pending')->first();
        if ($pendingPayment) return (int) $pendingPayment->amount;
        $paid = $project->paid();
        $outstanding = max(0, $project->contract_value - $paid);
        $target = intdiv($q->total * (int) Setting::get('deposit_percent', config('payments.deposit_percent')), 100);
        return min($outstanding, max(0, $paid < $target ? $target - $paid : $outstanding));
    }

    /** Creates a pending payment and returns the gateway checkout URL. */
    public function start(Quotation $q, string $gateway, ?int $amount = null): string
    {
        abort_unless($q->status === 'accepted' && $q->project, 409, 'Quotation is not accepted yet.');
        $g = $this->gateway($gateway);
        $p = DB::transaction(function () use ($q, $gateway, $amount) {
            // Serialize checkout creation on the project row (including on PostgreSQL/Neon).
            $project = $q->project()->lockForUpdate()->firstOrFail();
            $pending = $project->payments()->where('status', 'pending')->lockForUpdate()->first();
            if ($pending) {
                abort_unless($pending->method === $gateway, 409, 'A payment checkout is already in progress. Continue that checkout or ask staff to review it.');
                return $pending; // retries reuse the same provider reference and reserved amount
            }

            $paid = $project->paid();
            $available = max(0, $project->contract_value - $paid);
            $target = intdiv($q->total * (int) Setting::get('deposit_percent', config('payments.deposit_percent')), 100);
            $due = $paid < $target ? min($available, $target - $paid) : $available;
            $charge = $amount ?? $due;
            abort_if($charge <= 0, 422, 'Nothing left to pay.');
            abort_if($charge > $available, 422, 'Payment exceeds the outstanding contract balance.');

            return Payment::create(['project_id' => $project->id, 'amount' => $charge, 'method' => $gateway, 'status' => 'pending',
                'gateway_reference' => 'ADT-PAY-' . $project->id . '-' . Str::upper(Str::random(10))]);
        });
        $c = $q->enquiry->client;
        try {
            return $g->initialize($p, $c->email, $c->full_name, route('payment.callback', $gateway));
        } catch (\Throwable $exception) {
            $p->update(['status' => 'failed']);
            throw $exception;
        }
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
