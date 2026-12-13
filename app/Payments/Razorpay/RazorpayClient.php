<?php

namespace App\Payments\Razorpay;

use App\Payments\PaymentException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Thin wrapper over the Razorpay REST API (orders, payments, refunds) and its
 * signature checks. Amounts are in paise. Docs: https://razorpay.com/docs/api/
 */
class RazorpayClient
{
    public function __construct(private readonly array $config) {}

    public static function fromConfig(): self
    {
        return new self(config('payments.razorpay'));
    }

    public function isConfigured(): bool
    {
        return filled($this->config['key_id'] ?? null) && filled($this->config['key_secret'] ?? null);
    }

    public function keyId(): string
    {
        return (string) $this->config['key_id'];
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /** @return array{id: string, amount: int, status: string} */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return $this->send('post', 'orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => mb_substr($receipt, 0, 40),
            'notes' => $notes,
        ]);
    }

    /** @return list<array> payments attempted against a Razorpay order */
    public function orderPayments(string $orderId): array
    {
        return $this->send('get', "orders/{$orderId}/payments")['items'] ?? [];
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->send('get', "payments/{$paymentId}");
    }

    /** @return array{id: string, status: string, amount: int} */
    public function refund(string $paymentId, int $amountPaise, array $notes = []): array
    {
        return $this->send('post', "payments/{$paymentId}/refund", [
            'amount' => $amountPaise,
            'speed' => 'normal',
            'notes' => $notes,
        ]);
    }

    /** Checkout handler signature: HMAC-SHA256(order_id|payment_id, key_secret). */
    public function isValidPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) $this->config['key_secret']);

        return hash_equals($expected, $signature);
    }

    /** Webhook signature: HMAC-SHA256(raw body, webhook_secret). */
    public function isValidWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        if ($secret === '' || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $this->config['base_url'], '/'))
            ->withBasicAuth((string) $this->config['key_id'], (string) $this->config['key_secret'])
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['timeout'] ?? 15));
    }

    private function send(string $method, string $uri, array $body = []): array
    {
        if (! $this->isConfigured()) {
            throw new PaymentException('Razorpay keys are not configured.');
        }

        try {
            /** @var Response $response */
            $response = $method === 'get' ? $this->http()->get($uri) : $this->http()->post($uri, $body);
        } catch (Throwable $e) {
            throw new PaymentException('Could not reach Razorpay: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            $error = $response->json('error.description') ?: $response->body();
            throw new PaymentException("Razorpay {$uri} failed ({$response->status()}): {$error}");
        }

        return $response->json() ?? [];
    }
}
