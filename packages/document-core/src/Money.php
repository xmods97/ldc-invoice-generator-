<?php

declare(strict_types=1);

namespace Xmods\CommerceDocuments;

use InvalidArgumentException;
use OverflowException;

/**
 * Immutable monetary value stored exclusively in integer minor units.
 */
final class Money
{
    /** @var int */
    private $minorUnits;

    /** @var string */
    private $currency;

    private function __construct(int $minorUnits, string $currency)
    {
        $this->minorUnits = $minorUnits;
        $this->currency = self::normalizeCurrency($currency);
    }

    public static function fromMinorUnits(int $minorUnits, string $currency): self
    {
        return new self($minorUnits, $currency);
    }

    public static function zero(string $currency): self
    {
        return new self(0, $currency);
    }

    public function minorUnits(): int
    {
        return $this->minorUnits;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        if (
            ($other->minorUnits > 0 && $this->minorUnits > PHP_INT_MAX - $other->minorUnits)
            || ($other->minorUnits < 0 && $this->minorUnits < PHP_INT_MIN - $other->minorUnits)
        ) {
            throw new OverflowException('Money addition exceeds the supported integer range.');
        }

        return new self($this->minorUnits + $other->minorUnits, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        if (
            ($other->minorUnits < 0 && $this->minorUnits > PHP_INT_MAX + $other->minorUnits)
            || ($other->minorUnits > 0 && $this->minorUnits < PHP_INT_MIN + $other->minorUnits)
        ) {
            throw new OverflowException('Money subtraction exceeds the supported integer range.');
        }

        return new self($this->minorUnits - $other->minorUnits, $this->currency);
    }

    /**
     * Multiplies by a whole-number factor. Fractions and rounding are deliberately
     * outside this first value object so no floating-point arithmetic is introduced.
     */
    public function multiply(int $multiplier): self
    {
        $overflow = false;

        if ($this->minorUnits > 0) {
            $overflow = $multiplier > 0
                ? $this->minorUnits > intdiv(PHP_INT_MAX, $multiplier)
                : ($multiplier < 0 && $multiplier < intdiv(PHP_INT_MIN, $this->minorUnits));
        } elseif ($this->minorUnits < 0) {
            $overflow = $multiplier > 0
                ? $this->minorUnits < intdiv(PHP_INT_MIN, $multiplier)
                : ($multiplier < 0 && $this->minorUnits < intdiv(PHP_INT_MAX, $multiplier));
        }

        if ($overflow) {
            throw new OverflowException('Money multiplication exceeds the supported integer range.');
        }

        return new self($this->minorUnits * $multiplier, $this->currency);
    }

    public function compare(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->minorUnits <=> $other->minorUnits;
    }

    private static function normalizeCurrency(string $currency): string
    {
        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException('Currency must be a three-letter uppercase code.');
        }

        return $currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Money values must use the same currency.');
        }
    }
}
