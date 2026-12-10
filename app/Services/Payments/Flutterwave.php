<?php
namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Flutterwave extends Gateway
{
    public function name(): string { return 'flutterwave'; }
    public function enabled(): bool { return (bool) $this->cfg('secret'); }

    public function initialize(Payment $p, string $email, string $customer, string $callbackUrl): string
    {
        $r = Http::withToken($this->cfg('secret'))->timeout(20)->post($this->cfg('base') . '/payments', [
            'tx_ref' => $p->gateway_reference, 'amount' => $p->amount / 100, 'currency' => 'NGN', 'redirect_url' => $callbackUrl,
            'customer' => ['email' => $email, 'name' => $customer], 'customizations' => ['title' => config('planner.company')]])->throw();
        return $r->json('data.link');
    }

    public function verify(string $reference): array
    {
        $d = Http::withToken($this->cfg('secret'))->timeout(20)->get($this->cfg('base') . '/transactions/verify_by_reference', ['tx_ref' => $reference])->json('data') ?? [];
        $ok = ($d['status'] ?? '') === 'successful' && ($d['currency'] ?? '') === 'NGN';
        return ['paid' => $ok, 'amount' => (int) round(((float) ($d['amount'] ?? 0)) * 100)];
    }

    public function validSignature(Request $r): bool
    {
        $hash = (string) $this->cfg('hash');
        return $hash !== '' && hash_equals($hash, (string) $r->header('verif-hash'));
    }

    public function referenceFromWebhook(array $payload): ?string { return $payload['data']['tx_ref'] ?? null; }
    public function referenceFromCallback(Request $r): ?string { return $r->query('tx_ref'); }
}
