<?php

namespace App\Payments;

use App\Enums\PaymentStatus;

/**
 * Outcome of starting a payment. For COD nothing more is needed; a UPI gateway
 * would return requiresAction=true with a redirect URL / intent payload.
 */
final readonly class PaymentResult
{
    public function __construct(
        public PaymentStatus $status,
        public bool $requiresAction = false,
        public ?string $redirectUrl = null,
        public array $payload = [],
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'requires_action' => $this->requiresAction,
            'redirect_url' => $this->redirectUrl,
            'payload' => $this->payload,
        ];
    }
}
