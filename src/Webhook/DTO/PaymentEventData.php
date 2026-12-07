<?php

declare(strict_types=1);

namespace Tinker\Webhook\DTO;

use Tinker\Enum\PaymentStatus;

final class PaymentEventData
{
    public readonly string $id;
    public readonly PaymentStatus|string $status;
    public readonly string $reference;
    public readonly float $amount;
    public readonly string $currency;
    public readonly string $channel;
    public readonly string $createdAt;
    public readonly string|null $paidAt;
    public readonly string|null $country;
    public readonly float|null $refundedAmount;
    /** @var array<string, mixed>|null */
    public readonly array|null $refund;
    public readonly string|null $subscriptionId;
    public readonly string|null $externalCustomerId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->id = (string) ($data['id'] ?? $data['payment_id'] ?? '');
        $statusValue = $data['status'] ?? 'pending';
        $this->status = PaymentStatus::parse((string) $statusValue);
        $this->reference = (string) ($data['reference'] ?? '');
        $this->amount = (float) ($data['amount'] ?? 0);
        $this->currency = (string) ($data['currency'] ?? '');
        $this->channel = (string) ($data['channel'] ?? '');
        $this->createdAt = (string) ($data['created_at'] ?? '');
        $this->paidAt = $data['paid_at'] ?? null;
        $this->country = $data['country'] ?? null;
        $this->refundedAmount = isset($data['refunded_amount']) ? (float) $data['refunded_amount'] : null;
        $this->refund = is_array($data['refund'] ?? null) ? $data['refund'] : null;
        $this->subscriptionId = isset($data['subscription_id']) ? (string) $data['subscription_id'] : null;
        $this->externalCustomerId = isset($data['external_customer_id']) ? (string) $data['external_customer_id'] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => PaymentStatus::text($this->status),
            'reference' => $this->reference,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'channel' => $this->channel,
            'created_at' => $this->createdAt,
            'paid_at' => $this->paidAt,
        ] + array_filter([
            'country' => $this->country,
            'refunded_amount' => $this->refundedAmount,
            'refund' => $this->refund,
            'subscription_id' => $this->subscriptionId,
            'external_customer_id' => $this->externalCustomerId,
        ], static fn (mixed $value): bool => null !== $value);
    }
}
