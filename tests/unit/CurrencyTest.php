<?php

declare(strict_types=1);

namespace Xmods\CommerceDocuments\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Xmods\CommerceDocuments\Currency;

final class CurrencyTest extends TestCase
{
    public function testCreatesFromCode(): void
    {
        self::assertSame('EUR', Currency::fromCode('EUR')->code());
    }

    public function testEqualCodesAreEqualWithoutSharingIdentity(): void
    {
        $first = Currency::fromCode('EUR');
        $second = Currency::fromCode('EUR');

        self::assertNotSame($first, $second);
        self::assertTrue($first->equals($second));
    }

    public function testDifferentCodesAreNotEqual(): void
    {
        self::assertFalse(
            Currency::fromCode('EUR')->equals(Currency::fromCode('GBP'))
        );
    }

    /**
     * @dataProvider invalidCodes
     */
    public function testRejectsInvalidCode(string $code): void
    {
        $this->expectException(InvalidArgumentException::class);
        Currency::fromCode($code);
    }

    public function invalidCodes(): array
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
}
