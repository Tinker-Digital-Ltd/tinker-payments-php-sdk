<?php

declare(strict_types=1);

namespace Tinker\Webhook\DTO;

final class DisputeEventData
{
    public readonly string $disputeCaseId;
    public readonly string $normalizedCaseStatus;
    public readonly string|null $occurredAt;
    public readonly string|null $deadlineAt;
    public readonly int|null $amountMinor;
    public readonly int|null $amountExponent;
    public readonly string|null $currency;
    public readonly string|null $submissionId;
    public readonly string|null $submissionType;
    public readonly string|null $submissionStatus;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $text = static fn (mixed $value): string|null => is_string($value) ? $value : null;
        $this->disputeCaseId = (string) ($data['dispute_case_id'] ?? '');
        $this->normalizedCaseStatus = (string) ($data['normalized_case_status'] ?? '');
        $this->occurredAt = $text($data['occurred_at'] ?? null);
        $this->deadlineAt = $text($data['deadline_at'] ?? null);
        $this->amountMinor = is_numeric($data['amount_minor'] ?? null) ? (int) $data['amount_minor'] : null;
        $this->amountExponent = is_numeric($data['amount_exponent'] ?? null) ? (int) $data['amount_exponent'] : null;
        $this->currency = $text($data['currency'] ?? null);
        $this->submissionId = $text($data['submission_id'] ?? null);
        $this->submissionType = $text($data['submission_type'] ?? null);
        $this->submissionStatus = $text($data['submission_status'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'dispute_case_id' => $this->disputeCaseId,
            'normalized_case_status' => $this->normalizedCaseStatus,
            'occurred_at' => $this->occurredAt,
            'deadline_at' => $this->deadlineAt,
            'amount_minor' => $this->amountMinor,
            'amount_exponent' => $this->amountExponent,
            'currency' => $this->currency,
            'submission_id' => $this->submissionId,
            'submission_type' => $this->submissionType,
            'submission_status' => $this->submissionStatus,
        ];
    }
}
