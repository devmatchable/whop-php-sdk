<?php

declare(strict_types=1);

namespace Matchable\Whop\Dto\Payment;

use Matchable\Whop\Exception\MissingArgumentsException;

final readonly class Payment
{
    /**
     * @param array<string, mixed> $metadata
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $subStatus,
        public ?float $total,
        public ?float $subtotal,
        public ?float $usdTotal,
        public ?float $refundedAmount,
        public string $currency,
        public ?float $applicationFee,
        public array $metadata,
        public ?string $createdAt,
    ) {
    }

    /**
     * Hydrate a Payment from a Whop API response.
     *
     * The monetary value lives in `total`/`subtotal`/`usd_total` (numbers,
     * nullable) — there is no flat `amount` field. `status` carries the
     * machine status and `substatus` the friendly one. `application_fee` is an
     * object whose `amount` holds the fee.
     *
     * @param array<string, mixed> $data
     *
     * @throws MissingArgumentsException when id, status, or currency are absent
     */
    public static function create(array $data): self
    {
        $id = $data['id'] ?? null;

        if (!\is_string($id) || '' === $id) {
            throw MissingArgumentsException::forField(context: 'Payment response', field: 'id');
        }

        $status = $data['status'] ?? null;

        if (!\is_string($status) || '' === $status) {
            throw MissingArgumentsException::forField(context: 'Payment response', field: 'status');
        }

        $currencyRaw = $data['currency'] ?? null;

        if (!\is_string($currencyRaw) || '' === $currencyRaw) {
            throw MissingArgumentsException::forField(context: 'Payment response', field: 'currency');
        }

        // Whop renamed `sub_status` to `substatus`; accept both spellings so the
        // SDK tolerates either, preferring the current one.
        $subStatus = $data['substatus'] ?? $data['sub_status'] ?? null;

        $createdAt = $data['created_at'] ?? null;

        return new self(
            id: $id,
            status: $status,
            subStatus: \is_string($subStatus) ? $subStatus : null,
            total: self::toFloatOrNull($data['total'] ?? null),
            subtotal: self::toFloatOrNull($data['subtotal'] ?? null),
            usdTotal: self::toFloatOrNull($data['usd_total'] ?? null),
            refundedAmount: self::toFloatOrNull($data['refunded_amount'] ?? null),
            currency: strtoupper($currencyRaw),
            applicationFee: self::resolveApplicationFee($data),
            metadata: self::toStringKeyedArray($data['metadata'] ?? []),
            createdAt: \is_string($createdAt) ? $createdAt : null,
        );
    }

    /**
     * Resolve the application fee amount. The current API nests it inside an
     * `application_fee` object ({id, amount, ...}); a flat numeric
     * `application_fee` and an `application_fee_amount` sibling are also
     * accepted for resilience, in that order of precedence.
     *
     * @param array<string, mixed> $data
     */
    private static function resolveApplicationFee(array $data): ?float
    {
        $applicationFee = $data['application_fee'] ?? null;

        if (\is_array($applicationFee)) {
            return self::toFloatOrNull($applicationFee['amount'] ?? null);
        }

        return self::toFloatOrNull($applicationFee ?? $data['application_fee_amount'] ?? null);
    }

    private static function toFloatOrNull(mixed $value): ?float
    {
        // int values widen to float at the ?float return/property boundary.
        return \is_int($value) || \is_float($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function toStringKeyedArray(mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $k => $v) {
            if (\is_string($k)) {
                $result[$k] = $v;
            }
        }

        return $result;
    }
}
