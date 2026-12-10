<?php
namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Monnify extends Gateway
{
    public function name(): string { return 'monnify'; }
    public function enabled(): bool { return $this->cfg('api_key') && $this->cfg('secret') && $this->cfg('contract'); }

    private function token(): string
    {
        return Http::withBasicAuth($this->cfg('api_key'), $this->cfg('secret'))->timeout(20)->post($this->cfg('base') . '/api/v1/auth/login')->throw()->json('responseBody.accessToken');
    }

    public function initialize(Payment $p, string $email, string $customer, string $callbackUrl): string
    {
        $r = Http::withToken($this->token())->timeout(20)->post($this->cfg('base') . '/api/v1/merchant/transactions/init-transaction', [
            'amount' => $p->amount / 100, 'customerName' => $customer, 'customerEmail' => $email, 'paymentReference' => $p->gateway_reference,
            'paymentDescription' => 'Project payment', 'currencyCode' => 'NGN', 'contractCode' => $this->cfg('contract'), 'redirectUrl' => $callbackUrl,
            'paymentMethods' => ['CARD', 'ACCOUNT_TRANSFER']])->throw();
        return $r->json('responseBody.checkoutUrl');
    }

    public function verify(string $reference): array
    {
        $d = Http::withToken($this->token())->timeout(20)->get($this->cfg('base') . '/api/v2/merchant/transactions/query', ['paymentReference' => $reference])->json('responseBody') ?? [];
        return ['paid' => ($d['paymentStatus'] ?? '') === 'PAID', 'amount' => (int) round(((float) ($d['amountPaid'] ?? 0)) * 100)];
    }

    public function validSignature(Request $r): bool
    {
        $secret = (string) $this->cfg('secret');
        return $secret !== '' && hash_equals(hash_hmac('sha512', $r->getContent(), $secret), (string) $r->header('monnify-signature'));
    }

    public function referenceFromWebhook(array $payload): ?string { return $payload['eventData']['paymentReference'] ?? null; }
    public function referenceFromCallback(Request $r): ?string { return $r->query('paymentReference'); }
}
