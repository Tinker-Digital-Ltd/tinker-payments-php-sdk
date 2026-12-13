<?php

declare(strict_types=1);

namespace Tinker\Exception;

final class FeatureNotSupportedException extends ApiException
{
    public const CODE = 'FEATURE_NOT_SUPPORTED';

    public function getGateway(): string|null
    {
        return is_string($this->errorDetails['gateway'] ?? null) ? $this->errorDetails['gateway'] : null;
    }

    public function getFeature(): string|null
    {
        return is_string($this->errorDetails['feature'] ?? null) ? $this->errorDetails['feature'] : null;
    }

    /** @return list<string> */
    public function getAlternatives(): array
    {
        return is_array($this->errorDetails['alternatives'] ?? null) ? array_values($this->errorDetails['alternatives']) : [];
    }
}
