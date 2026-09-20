<?php

declare(strict_types=1);

namespace App\Domain\Providers\Demo;

final class DemoProviderC extends AbstractDemoProvider
{
    public function getProviderCode(): string
    {
        return 'DEMO_C';
    }
}
