<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Exceptions;

use App\Domain\Wallet\ValueObjects\Money;
use DomainException;

class InsufficientFundsException extends DomainException
{
    public function __construct(
        public readonly Money $required,
        public readonly Money $available
    ) {
        parent::__construct(
            sprintf(
                'الرصيد المتاح غير كافٍ لإتمام العملية. المطلوب: %s %s، المتاح: %s %s',
                $required->toDecimal(2),
                $required->currency,
                $available->toDecimal(2),
                $available->currency
            )
        );
    }
}
