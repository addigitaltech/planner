<?php
namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

abstract class Gateway
{
    abstract public function name(): string;
    abstract public function enabled(): bool;                       // credentials present
    /** Returns the hosted checkout URL. Amount on $p is integer kobo. */
    abstract public function initialize(Payment $p, string $email, string $customer, string $callbackUrl): string;
    /** Server-to-server verification. @return array{paid:bool,amount:int} amount in kobo */
    abstract public function verify(string $reference): array;
    abstract public function validSignature(Request $r): bool;
    abstract public function referenceFromWebhook(array $payload): ?string;
    abstract public function referenceFromCallback(Request $r): ?string;

    protected function cfg(string $key): mixed { return config("payments.gateways.{$this->name()}.$key"); }
}
