<?php

declare(strict_types=1);

namespace Xmods\CommerceDocuments\Tests;

use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;
use TypeError;
use Xmods\CommerceDocuments\Currency;
use Xmods\CommerceDocuments\Money;

final class MoneyTest extends TestCase
{
    private function currency(string $code = 'EUR'): Currency
    {
        return Currency::fromCode($code);
    }

    public function testCreatesFromMinorUnits(): void
    {
        $currency = $this->currency();
        $money = Money::fromMinorUnits(12345, $currency);

        self::assertSame(12345, $money->minorUnits());
        self::assertSame($currency, $money->currency());
    }

    public function testCreatesZero(): void
    {
        $currency = $this->currency('GBP');
        $money = Money::zero($currency);

        self::assertSame(0, $money->minorUnits());
        self::assertSame($currency, $money->currency());
    }

    public function testSupportsNegativeValues(): void
    {
        self::assertSame(-250, Money::fromMinorUnits(-250, $this->currency())->minorUnits());
    }

    public function testAddsValuesWithoutChangingOperands(): void
    {
        $currency = $this->currency();
        $left = Money::fromMinorUnits(120, $currency);
        $right = Money::fromMinorUnits(30, $currency);
        $sum = $left->add($right);

        self::assertSame(150, $sum->minorUnits());
        self::assertSame(120, $left->minorUnits());
        self::assertSame(30, $right->minorUnits());
        self::assertNotSame($left, $sum);
    }

    public function testSubtractsValues(): void
    {
        $currency = $this->currency();
        $result = Money::fromMinorUnits(120, $currency)
            ->subtract(Money::fromMinorUnits(170, $currency));

        self::assertSame(-50, $result->minorUnits());
    }

    public function testMultipliesByWholeNumberWithoutChangingOriginal(): void
    {
        $original = Money::fromMinorUnits(-125, $this->currency());
        $result = $original->multiply(3);

        self::assertSame(-375, $result->minorUnits());
        self::assertSame(-125, $original->minorUnits());
        self::assertNotSame($original, $result);
    }

    public function testComparesValues(): void
    {
        $currency = $this->currency();
        $base = Money::fromMinorUnits(100, $currency);

        self::assertSame(-1, $base->compare(Money::fromMinorUnits(101, $currency)));
        self::assertSame(0, $base->compare(Money::fromMinorUnits(100, $currency)));
        self::assertSame(1, $base->compare(Money::fromMinorUnits(99, $currency)));
    }

    /**
     * @dataProvider differentCurrencyOperations
     */
    public function testRejectsArithmeticAndComparisonAcrossCurrencies(string $operation): void
    {
        $left = Money::fromMinorUnits(100, $this->currency());
        $right = Money::fromMinorUnits(100, $this->currency('GBP'));

        $this->expectException(InvalidArgumentException::class);
        $left->{$operation}($right);
    }

    public function differentCurrencyOperations(): array
    {
        return [
            'addition' => ['add'],
            'subtraction' => ['subtract'],
            'comparison' => ['compare'],
        ];
    }

    public function testRejectsNonIntegerMinorUnits(): void
    {
        $this->expectException(TypeError::class);
        Money::fromMinorUnits(1.5, $this->currency());
    }

    public function testRejectsNonIntegerMultiplier(): void
    {
        $this->expectException(TypeError::class);
        Money::fromMinorUnits(100, $this->currency())->multiply(1.5);
    }

    public function testSupportsIntegerBoundaries(): void
    {
        $currency = $this->currency();

        self::assertSame(PHP_INT_MAX, Money::fromMinorUnits(PHP_INT_MAX, $currency)->minorUnits());
        self::assertSame(PHP_INT_MIN, Money::fromMinorUnits(PHP_INT_MIN, $currency)->minorUnits());
    }

    public function testDetectsAdditionOverflow(): void
    {
        $currency = $this->currency();
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MAX, $currency)->add(Money::fromMinorUnits(1, $currency));
    }

    public function testDetectsSubtractionOverflow(): void
    {
        $currency = $this->currency();
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MIN, $currency)->subtract(Money::fromMinorUnits(1, $currency));
    }

    public function testDetectsMultiplicationOverflow(): void
    {
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MAX, $this->currency())->multiply(2);
    }
}
