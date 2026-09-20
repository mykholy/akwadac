<?php

declare(strict_types=1);

namespace App\Domain\Providers\Enums;

enum DemoScenario: string
{
    case NORMAL_SUCCESS = 'NORMAL_SUCCESS';
    case SLOW_SUCCESS = 'SLOW_SUCCESS';
    case PENDING_THEN_SUCCESS = 'PENDING_THEN_SUCCESS';
    case OUT_OF_STOCK = 'OUT_OF_STOCK';
    case CONFIRMED_FAILURE = 'CONFIRMED_FAILURE';
    case TIMEOUT_UNKNOWN = 'TIMEOUT_UNKNOWN';
    case PROVIDER_UNAVAILABLE = 'PROVIDER_UNAVAILABLE';
}
