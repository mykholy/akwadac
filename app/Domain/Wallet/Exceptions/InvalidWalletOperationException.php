<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Exceptions;

use DomainException;

class InvalidWalletOperationException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
