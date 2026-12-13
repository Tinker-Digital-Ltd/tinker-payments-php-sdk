<?php

declare(strict_types=1);

namespace Tinker\Model\DTO;

use Tinker\Enum\Gateway;

final class InitiatePaymentRequest
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public readonly float $amount,
        public readonly string $currency,
        public readonly Gateway|string|null $gateway,
        public readonly string $merchantReference,
        public readonly string $returnUrl,
        public readonly string|null $customerPhone = null,
        public readonly string|null $customerEmail = null,
        public readonly string|null $transactionDesc = null,
        public readonly array|null $metadata = null,
        public readonly string|null $paymentMethod = null,
        public readonly string|null $customerName = null,
        public readonly string|null $country = null,
        public readonly string|null $productId = null,
        public readonly string|null $externalCustomerId = null,
        public readonly string|null $presentedOfferingId = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $gatewayValue = $this->gateway instanceof Gateway ? $this->gateway->value : $this->gateway;

        $payload = [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'gateway' => $gatewayValue,
            'merchantReference' => $this->merchantReference,
            'returnUrl' => $this->returnUrl,
        ];

        if (null === $gatewayValue) {
            unset($payload['gateway']);
        }

        if (null !== $this->customerPhone) {
            $payload['customerPhone'] = $this->customerPhone;
        }

        if (null !== $this->customerEmail) {
            $payload['customerEmail'] = $this->customerEmail;
        }

        if (null !== $this->customerName) {
            $payload['customerName'] = $this->customerName;
        }

        if (null !== $this->country) {
            $payload['country'] = $this->country;
        }

        if (null !== $this->transactionDesc) {
            $payload['transactionDesc'] = $this->transactionDesc;
        }

        if (null !== $this->metadata) {
            $payload['metadata'] = $this->metadata;
        }

        if (null !== $this->paymentMethod) {
            $payload['paymentMethod'] = $this->paymentMethod;
        }

        foreach (['product_id' => $this->productId, 'external_customer_id' => $this->externalCustomerId, 'presented_offering_id' => $this->presentedOfferingId] as $name => $value) {
            if (null !== $value) {
                $payload[$name] = $value;
            }
        }

        return $payload;
    }
}
