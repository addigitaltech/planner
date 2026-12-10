<?php
namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Paystack extends Gateway
{
    public function name(): string { return 'paystack'; }
    public function enabled(): bool { return (bool) $this->cfg('secret'); }

    public function initialize(Payment $p, string $email, string $customer, string $callbackUrl): string
    {
        $r = Http::withToken($this->cfg('secret'))->timeout(20)->post($this->cfg('base') . '/transaction/initialize', [
            'email' => $email, 'amount' => $p->amount, 'reference' => $p->gateway_reference, 'callback_url' => $callbackUrl,
            'metadata' => ['payment_id' => $p->id, 'customer' => $customer]])->throw();
        return $r->json('data.authorization_url');
    }

    public function verify(string $reference): array
    {
        $d = Http::withToken($this->cfg('secret'))->timeout(20)->get($this->cfg('base') . '/transaction/verify/' . urlencode($reference))->json('data') ?? [];
        return ['paid' => ($d['status'] ?? '') === 'success', 'amount' => (int) ($d['amount'] ?? 0)];
    }

    public function validSignature(Request $r): bool
    {
        $secret = (string) $this->cfg('secret');
        return $secret !== '' && hash_equals(hash_hmac('sha512', $r->getContent(), $secret), (string) $r->header('x-paystack-signature'));
    }

    public function referenceFromWebhook(array $payload): ?string { return $payload['data']['reference'] ?? null; }
    public function referenceFromCallback(Request $r): ?string { return $r->query('reference') ?? $r->query('trxref'); }
}
