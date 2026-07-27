<?php

declare(strict_types=1);

namespace Xmods\CommerceDocuments\Tests;

use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;
use TypeError;
use Xmods\CommerceDocuments\Money;

final class MoneyTest extends TestCase
{
    public function testCreatesFromMinorUnits(): void
    {
        $money = Money::fromMinorUnits(12345, 'EUR');

        self::assertSame(12345, $money->minorUnits());
        self::assertSame('EUR', $money->currency());
    }

    public function testCreatesZero(): void
    {
        $money = Money::zero('GBP');

        self::assertSame(0, $money->minorUnits());
        self::assertSame('GBP', $money->currency());
    }

    public function testSupportsNegativeValues(): void
    {
        self::assertSame(-250, Money::fromMinorUnits(-250, 'EUR')->minorUnits());
    }

    public function testAddsValuesWithoutChangingOperands(): void
    {
        $left = Money::fromMinorUnits(120, 'EUR');
        $right = Money::fromMinorUnits(30, 'EUR');
        $sum = $left->add($right);

        self::assertSame(150, $sum->minorUnits());
        self::assertSame(120, $left->minorUnits());
        self::assertSame(30, $right->minorUnits());
        self::assertNotSame($left, $sum);
    }

    public function testSubtractsValues(): void
    {
        $result = Money::fromMinorUnits(120, 'EUR')
            ->subtract(Money::fromMinorUnits(170, 'EUR'));

        self::assertSame(-50, $result->minorUnits());
    }

    public function testMultipliesByWholeNumberWithoutChangingOriginal(): void
    {
        $original = Money::fromMinorUnits(-125, 'EUR');
        $result = $original->multiply(3);

        self::assertSame(-375, $result->minorUnits());
        self::assertSame(-125, $original->minorUnits());
        self::assertNotSame($original, $result);
    }

    public function testComparesValues(): void
    {
        $base = Money::fromMinorUnits(100, 'EUR');

        self::assertSame(-1, $base->compare(Money::fromMinorUnits(101, 'EUR')));
        self::assertSame(0, $base->compare(Money::fromMinorUnits(100, 'EUR')));
        self::assertSame(1, $base->compare(Money::fromMinorUnits(99, 'EUR')));
    }

    /**
     * @dataProvider differentCurrencyOperations
     */
    public function testRejectsArithmeticAndComparisonAcrossCurrencies(string $operation): void
    {
        $left = Money::fromMinorUnits(100, 'EUR');
        $right = Money::fromMinorUnits(100, 'GBP');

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

    /**
     * @dataProvider invalidCurrencies
     */
    public function testRejectsInvalidCurrency(string $currency): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromMinorUnits(1, $currency);
    }

    public function invalidCurrencies(): array
    {
        return [
            'empty' => [''],
            'lowercase' => ['eur'],
            'too short' => ['EU'],
            'too long' => ['EURO'],
            'numeric' => ['123'],
            'whitespace' => [' EUR '],
        ];
    }

    public function testRejectsNonIntegerMinorUnits(): void
    {
        $this->expectException(TypeError::class);
        Money::fromMinorUnits(1.5, 'EUR');
    }

    public function testRejectsNonIntegerMultiplier(): void
    {
        $this->expectException(TypeError::class);
        Money::fromMinorUnits(100, 'EUR')->multiply(1.5);
    }

    public function testSupportsIntegerBoundaries(): void
    {
        self::assertSame(PHP_INT_MAX, Money::fromMinorUnits(PHP_INT_MAX, 'EUR')->minorUnits());
        self::assertSame(PHP_INT_MIN, Money::fromMinorUnits(PHP_INT_MIN, 'EUR')->minorUnits());
    }

    public function testDetectsAdditionOverflow(): void
    {
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MAX, 'EUR')->add(Money::fromMinorUnits(1, 'EUR'));
    }

    public function testDetectsSubtractionOverflow(): void
    {
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MIN, 'EUR')->subtract(Money::fromMinorUnits(1, 'EUR'));
    }

    public function testDetectsMultiplicationOverflow(): void
    {
        $this->expectException(OverflowException::class);
        Money::fromMinorUnits(PHP_INT_MAX, 'EUR')->multiply(2);
    }
}
