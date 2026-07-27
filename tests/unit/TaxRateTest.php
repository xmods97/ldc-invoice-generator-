<?php

declare(strict_types=1);

namespace Xmods\CommerceDocuments\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TypeError;
use Xmods\CommerceDocuments\Currency;
use Xmods\CommerceDocuments\Money;
use Xmods\CommerceDocuments\TaxRate;

final class TaxRateTest extends TestCase
{
    private function money(int $minorUnits): Money
    {
        return Money::fromMinorUnits($minorUnits, Currency::fromCode('EUR'));
    }

    public function testCreatesFromPartsPerMillion(): void
    {
        $rate = TaxRate::fromPartsPerMillion(230000);

        self::assertSame(230000, $rate->partsPerMillion());
    }

    public function testCreatesZero(): void
    {
        self::assertSame(0, TaxRate::zero()->partsPerMillion());
    }

    public function testComparesByValue(): void
    {
        $first = TaxRate::fromPartsPerMillion(82500);
        $second = TaxRate::fromPartsPerMillion(82500);

        self::assertNotSame($first, $second);
        self::assertTrue($first->equals($second));
        self::assertFalse($first->equals(TaxRate::fromPartsPerMillion(82501)));
    }

    public function testCalculatesTaxWithoutChangingMoney(): void
    {
        $net = $this->money(10000);
        $tax = TaxRate::fromPartsPerMillion(230000)->calculateTax($net);

        self::assertSame(2300, $tax->minorUnits());
        self::assertSame($net->currency(), $tax->currency());
        self::assertSame(10000, $net->minorUnits());
        self::assertNotSame($net, $tax);
    }

    public function testPreservesCurrencyWithoutCountryDefaults(): void
    {
        $currency = Currency::fromCode('GBP');
        $net = Money::fromMinorUnits(10000, $currency);
        $tax = TaxRate::fromPartsPerMillion(200000)->calculateTax($net);

        self::assertSame($currency, $tax->currency());
    }

    /**
     * @dataProvider halfAwayFromZeroCases
     */
    public function testRoundsHalfAwayFromZero(
        int $minorUnits,
        int $partsPerMillion,
        int $expected
    ): void {
        $tax = TaxRate::fromPartsPerMillion($partsPerMillion)
            ->calculateTax($this->money($minorUnits));

        self::assertSame($expected, $tax->minorUnits());
    }

    public function halfAwayFromZeroCases(): array
    {
        return [
            'below positive half' => [1, 499999, 0],
            'positive half' => [1, 500000, 1],
            'above positive half' => [1, 500001, 1],
            'below negative half' => [-1, 499999, 0],
            'negative half' => [-1, 500000, -1],
            'above negative half' => [-1, 500001, -1],
        ];
    }

    public function testHandlesPositiveIntegerBoundary(): void
    {
        $tax = TaxRate::fromPartsPerMillion(1000000)
            ->calculateTax($this->money(PHP_INT_MAX));

        self::assertSame(PHP_INT_MAX, $tax->minorUnits());
    }

    public function testHandlesNegativeIntegerBoundary(): void
    {
        $tax = TaxRate::fromPartsPerMillion(1000000)
            ->calculateTax($this->money(PHP_INT_MIN));

        self::assertSame(PHP_INT_MIN, $tax->minorUnits());
    }

    /**
     * @dataProvider invalidRates
     */
    public function testRejectsOutOfRangeRate(int $partsPerMillion): void
    {
        $this->expectException(InvalidArgumentException::class);
        TaxRate::fromPartsPerMillion($partsPerMillion);
    }

    public function invalidRates(): array
    {
        return [
            'negative' => [-1],
            'above one hundred percent' => [1000001],
        ];
    }

    public function testRejectsFloatingPointRate(): void
    {
        $this->expectException(TypeError::class);
        TaxRate::fromPartsPerMillion(230000.5);
    }
}
