<?php

declare(strict_types=1);

namespace Tinker\Model\DTO;

final class CreateSubscriptionRequest
{
    public function __construct(
        public readonly string $planId,
        public readonly string $gateway,
        public readonly SubscriptionCustomer $customer,
        public readonly string|null $paymentMethodId = null,
        public readonly string|null $billingPeriod = null,
        public readonly string|null $country = null,
        public readonly string|null $returnUrl = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'plan_id' => $this->planId,
            'gateway' => $this->gateway,
            'customer' => $this->customer->toArray(),
        ];

        if (null !== $this->paymentMethodId) {
            $data['payment_method_id'] = $this->paymentMethodId;
        }

        if (null !== $this->billingPeriod) {
            $data['billing_period'] = $this->billingPeriod;
        }

        if (null !== $this->country) {
            $data['country'] = $this->country;
        }

        if (null !== $this->returnUrl) {
            $data['return_url'] = $this->returnUrl;
        }

        return $data;
    }
}
