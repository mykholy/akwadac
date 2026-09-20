<?php

declare(strict_types=1);

namespace App\Domain\Wallet\ValueObjects;

use InvalidArgumentException;

final class Money
{
    private const DEFAULT_SCALE = 6;

    public readonly string $amount;

    public readonly string $currency;

    public function __construct(string|int $amount, string $currency = 'EGP')
    {
        $stringAmount = (string) $amount;

        if (! is_numeric($stringAmount)) {
            throw new InvalidArgumentException("Invalid numeric money amount: [{$stringAmount}]");
        }

        // Normalize to scale 6 using bcadd
        $this->amount = bcadd($stringAmount, '0', self::DEFAULT_SCALE);
        $this->currency = strtoupper(trim($currency));
    }

    public static function of(string|int $amount, string $currency = 'EGP'): self
    {
        return new self($amount, $currency);
    }

    public static function zero(string $currency = 'EGP'): self
    {
        return new self('0', $currency);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);
        $result = bcadd($this->amount, $other->amount, self::DEFAULT_SCALE);

        return new self($result, $this->currency);
    }

    public function add(self $other): self
    {
        return $this->plus($other);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);
        $result = bcsub($this->amount, $other->amount, self::DEFAULT_SCALE);

        return new self($result, $this->currency);
    }

    public function subtract(self $other): self
    {
        return $this->minus($other);
    }

    public function multipliedBy(string|int $multiplier, int $scale = self::DEFAULT_SCALE): self
    {
        $strMultiplier = (string) $multiplier;
        if (! is_numeric($strMultiplier)) {
            throw new InvalidArgumentException("Multiplier must be numeric: [{$strMultiplier}]");
        }

        $result = bcmul($this->amount, $strMultiplier, $scale);

        return new self($result, $this->currency);
    }

    public function multiply(string|int $multiplier, int $scale = self::DEFAULT_SCALE): self
    {
        return $this->multipliedBy($multiplier, $scale);
    }

    public function dividedBy(string|int $divisor, int $scale = self::DEFAULT_SCALE): self
    {
        $strDivisor = (string) $divisor;
        if (! is_numeric($strDivisor) || bccomp($strDivisor, '0', self::DEFAULT_SCALE) === 0) {
            throw new InvalidArgumentException("Divisor must be non-zero numeric: [{$strDivisor}]");
        }

        $result = bcdiv($this->amount, $strDivisor, $scale);

        return new self($result, $this->currency);
    }

    public function divide(string|int $divisor, int $scale = self::DEFAULT_SCALE): self
    {
        return $this->dividedBy($divisor, $scale);
    }

    public function percentage(string|int $percent, int $scale = self::DEFAULT_SCALE): self
    {
        $strPercent = (string) $percent;
        $fraction = bcdiv($strPercent, '100', 8);
        $result = bcmul($this->amount, $fraction, $scale);

        return new self($result, $this->currency);
    }

    public function isGreaterThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::DEFAULT_SCALE) > 0;
    }

    public function isGreaterThanOrEqualTo(self $other): bool
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::DEFAULT_SCALE) >= 0;
    }

    public function isLessThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::DEFAULT_SCALE) < 0;
    }

    public function isLessThanOrEqualTo(self $other): bool
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::DEFAULT_SCALE) <= 0;
    }

    public function isEqualTo(self $other): bool
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::DEFAULT_SCALE) === 0;
    }

    public function equals(self $other): bool
    {
        return $this->isEqualTo($other);
    }

    public function isZero(): bool
    {
        return bccomp($this->amount, '0', self::DEFAULT_SCALE) === 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', self::DEFAULT_SCALE) > 0;
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', self::DEFAULT_SCALE) < 0;
    }

    public function toDecimal(int $scale = self::DEFAULT_SCALE): string
    {
        return bcadd($this->amount, '0', $scale);
    }

    public function format(int $decimals = 2): string
    {
        $rounded = bcadd($this->amount, '0', $decimals);

        return number_format((float) $rounded, $decimals, '.', ',');
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function __toString(): string
    {
        return $this->toDecimal();
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Currency mismatch: [{$this->currency}] vs [{$other->currency}]");
        }
    }
}
