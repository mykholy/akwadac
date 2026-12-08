<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Wallet\ValueObjects\Money;
use DomainException;

final class ProviderCostConverter
{
    public static function convert(Money $money, string $currency = 'EGP'): Money
    {
        $currency = strtoupper($currency);
        if ($money->currency === $currency) {
            return $money;
        }
        $rate = (string) config('kuwait-star.usd_to_egp');
        if (! preg_match('/^\d+(?:\.\d{1,6})?$/D', $rate) || bccomp($rate, '0', 6) <= 0) {
            throw new DomainException('A valid provider USD/EGP rate is required.');
        }
        return match ([$money->currency, $currency]) {
            ['USD', 'EGP'] => Money::of(bcmul($money->amount, $rate, 6), 'EGP'),
            ['EGP', 'USD'] => Money::of(bcdiv($money->amount, $rate, 6), 'USD'),
            default => throw new DomainException('Unsupported provider currency conversion.'),
        };
    }
}
