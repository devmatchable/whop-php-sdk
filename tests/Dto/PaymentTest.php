<?php

declare(strict_types=1);

namespace Matchable\Whop\Tests\Dto;

use Matchable\Whop\Dto\Payment\Payment;
use Matchable\Whop\Exception\MissingArgumentsException;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    public function testCreateMapsAllFields(): void
    {
        $payment = Payment::create([
            'id' => 'pay_1',
            'status' => 'paid',
            'substatus' => 'succeeded',
            'total' => 25.5,
            'subtotal' => 24.0,
            'usd_total' => 27.25,
            'refunded_amount' => 5.0,
            'currency' => 'usd',
            'application_fee' => ['id' => 'fee_1', 'amount' => 1.25],
            'metadata' => ['ref' => 'order_42'],
            'created_at' => '2024-01-01T00:00:00Z',
        ]);

        self::assertSame('pay_1', $payment->id);
        self::assertSame('paid', $payment->status);
        self::assertSame('succeeded', $payment->subStatus);
        self::assertSame(25.5, $payment->total);
        self::assertSame(24.0, $payment->subtotal);
        self::assertSame(27.25, $payment->usdTotal);
        self::assertSame(5.0, $payment->refundedAmount);
        self::assertSame('USD', $payment->currency);
        self::assertSame(1.25, $payment->applicationFee);
        self::assertSame(['ref' => 'order_42'], $payment->metadata);
        self::assertSame('2024-01-01T00:00:00Z', $payment->createdAt);
    }

    public function testCreateWidensIntegerMonetaryValuesToFloat(): void
    {
        $payment = Payment::create([
            'id' => 'pay_int',
            'status' => 'paid',
            'total' => 25,
            'subtotal' => 24,
            'usd_total' => 27,
            'refunded_amount' => 0,
            'currency' => 'USD',
        ]);

        self::assertSame(25.0, $payment->total);
        self::assertSame(24.0, $payment->subtotal);
        self::assertSame(27.0, $payment->usdTotal);
        self::assertSame(0.0, $payment->refundedAmount);
    }

    public function testCreateReadsSubstatusBeforeLegacySubStatus(): void
    {
        $payment = Payment::create([
            'id' => 'pay_2',
            'status' => 'paid',
            'substatus' => 'current',
            'sub_status' => 'legacy',
            'currency' => 'USD',
        ]);

        self::assertSame('current', $payment->subStatus);
    }

    public function testCreateFallsBackToLegacySubStatusKey(): void
    {
        $payment = Payment::create([
            'id' => 'pay_3',
            'status' => 'paid',
            'sub_status' => 'legacy',
            'currency' => 'USD',
        ]);

        self::assertSame('legacy', $payment->subStatus);
    }

    public function testCreateReadsApplicationFeeFromObjectAmount(): void
    {
        $payment = Payment::create([
            'id' => 'pay_4',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee' => ['id' => 'fee_9', 'amount' => 3.5, 'currency' => 'usd'],
        ]);

        self::assertSame(3.5, $payment->applicationFee);
    }

    public function testCreateReadsApplicationFeeFromFlatNumericValue(): void
    {
        $payment = Payment::create([
            'id' => 'pay_5',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee' => 2,
        ]);

        self::assertSame(2.0, $payment->applicationFee);
    }

    public function testCreateFallsBackToApplicationFeeAmountKey(): void
    {
        $payment = Payment::create([
            'id' => 'pay_6',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee_amount' => 4.0,
        ]);

        self::assertSame(4.0, $payment->applicationFee);
    }

    public function testCreateApplicationFeeObjectTakesPrecedenceOverAmountKey(): void
    {
        $payment = Payment::create([
            'id' => 'pay_7',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee' => ['amount' => 7.0],
            'application_fee_amount' => 99.0,
        ]);

        self::assertSame(7.0, $payment->applicationFee);
    }

    public function testCreateFlatApplicationFeeTakesPrecedenceOverAmountKey(): void
    {
        $payment = Payment::create([
            'id' => 'pay_flat',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee' => 6,
            'application_fee_amount' => 88,
        ]);

        self::assertSame(6.0, $payment->applicationFee);
    }

    public function testCreateNullsApplicationFeeWhenObjectHasNoAmount(): void
    {
        $payment = Payment::create([
            'id' => 'pay_8',
            'status' => 'paid',
            'currency' => 'USD',
            'application_fee' => ['id' => 'fee_only'],
        ]);

        self::assertNull($payment->applicationFee);
    }

    public function testCreateNormalizesOptionalFieldDefaults(): void
    {
        $payment = Payment::create([
            'id' => 'pay_9',
            'status' => 'pending',
            'currency' => 'eur',
        ]);

        self::assertNull($payment->subStatus);
        self::assertNull($payment->total);
        self::assertNull($payment->subtotal);
        self::assertNull($payment->usdTotal);
        self::assertNull($payment->refundedAmount);
        self::assertNull($payment->applicationFee);
        self::assertSame('EUR', $payment->currency);
        self::assertSame([], $payment->metadata);
        self::assertNull($payment->createdAt);
    }

    public function testCreateNullsNonNumericMonetaryValues(): void
    {
        $payment = Payment::create([
            'id' => 'pay_10',
            'status' => 'paid',
            'currency' => 'USD',
            'total' => '25.50',
            'subtotal' => null,
        ]);

        self::assertNull($payment->total);
        self::assertNull($payment->subtotal);
    }

    public function testCreateNullsNonStringSubStatus(): void
    {
        $payment = Payment::create([
            'id' => 'pay_11',
            'status' => 'paid',
            'currency' => 'USD',
            'substatus' => 123,
        ]);

        self::assertNull($payment->subStatus);
    }

    public function testCreateNullsNonStringCreatedAt(): void
    {
        $payment = Payment::create([
            'id' => 'pay_12',
            'status' => 'paid',
            'currency' => 'USD',
            'created_at' => 1700000000,
        ]);

        self::assertNull($payment->createdAt);
    }

    public function testCreateUppercasesCurrency(): void
    {
        $payment = Payment::create([
            'id' => 'pay_13',
            'status' => 'paid',
            'currency' => 'gbp',
        ]);

        self::assertSame('GBP', $payment->currency);
    }

    public function testCreateFiltersNonStringMetadataKeys(): void
    {
        $payment = Payment::create([
            'id' => 'pay_14',
            'status' => 'paid',
            'currency' => 'USD',
            'metadata' => ['keep' => 'yes', 0 => 'drop'],
        ]);

        self::assertSame(['keep' => 'yes'], $payment->metadata);
    }

    public function testCreatePreservesMultipleStringMetadataKeys(): void
    {
        $payment = Payment::create([
            'id' => 'pay_meta',
            'status' => 'paid',
            'currency' => 'USD',
            'metadata' => ['a' => '1', 'b' => '2'],
        ]);

        self::assertSame(['a' => '1', 'b' => '2'], $payment->metadata);
    }

    public function testCreateDefaultsMetadataToEmptyArrayWhenNotArray(): void
    {
        $payment = Payment::create([
            'id' => 'pay_15',
            'status' => 'paid',
            'currency' => 'USD',
            'metadata' => 'not-an-array',
        ]);

        self::assertSame([], $payment->metadata);
    }

    public function testCreateThrowsWhenIdMissing(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['status' => 'paid', 'currency' => 'USD']);
    }

    public function testCreateThrowsWhenIdEmpty(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['id' => '', 'status' => 'paid', 'currency' => 'USD']);
    }

    public function testCreateThrowsWhenStatusMissing(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['id' => 'pay_16', 'currency' => 'USD']);
    }

    public function testCreateThrowsWhenStatusEmpty(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['id' => 'pay_16', 'status' => '', 'currency' => 'USD']);
    }

    public function testCreateThrowsWhenCurrencyMissing(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['id' => 'pay_17', 'status' => 'paid']);
    }

    public function testCreateThrowsWhenCurrencyEmpty(): void
    {
        $this->expectException(MissingArgumentsException::class);
        Payment::create(['id' => 'pay_17', 'status' => 'paid', 'currency' => '']);
    }
}
