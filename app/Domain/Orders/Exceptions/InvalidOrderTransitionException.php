<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use App\Domain\Orders\Enums\OrderStatus;
use DomainException;

class InvalidOrderTransitionException extends DomainException
{
    public function __construct(
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
        string $reason = ''
    ) {
        $message = sprintf(
            'Cannot transition order from status [%s] to [%s]%s.',
            $from->value,
            $to->value,
            $reason !== '' ? " ($reason)" : ''
        );

        parent::__construct($message);
    }
}
