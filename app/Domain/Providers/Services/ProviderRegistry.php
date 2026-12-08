<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Providers\Contracts\ProviderInterface;
use App\Domain\Providers\Demo\AbstractDemoProvider;
use App\Domain\Providers\Demo\DemoProviderA;
use App\Domain\Providers\Demo\DemoProviderB;
use App\Domain\Providers\Demo\DemoProviderC;
use Illuminate\Contracts\Container\Container;
use App\Domain\Providers\KuwaitStar\KuwaitStarProvider;
use InvalidArgumentException;

class ProviderRegistry
{
    /**
     * @var array<string, class-string<ProviderInterface>|ProviderInterface>
     */
    protected array $providers = [
        'DEMO_A' => DemoProviderA::class,
        'DEMO_B' => DemoProviderB::class,
        'DEMO_C' => DemoProviderC::class,
        KuwaitStarProvider::CODE => KuwaitStarProvider::class,
    ];

    public function __construct(
        protected Container $container
    ) {}

    public function register(string $code, string|ProviderInterface $provider): void
    {
        $this->providers[$code] = $provider;
    }

    public function get(string $code): ProviderInterface
    {
        if (isset($this->providers[$code])) {
            $provider = $this->providers[$code];

            if ($provider instanceof ProviderInterface) {
                return $provider;
            }

            return $this->container->make($provider);
        }

        // Dynamic demo provider fallback only for known demo/seed codes.
        if (! str_starts_with($code, 'DEMO_') && ! str_starts_with($code, 'PROV_')) {
            throw new InvalidArgumentException('Unknown provider code.');
        }
        return new class($this->container->make(DemoScenarioEngine::class), $code) extends AbstractDemoProvider
        {
            public function __construct(
                DemoScenarioEngine $scenarioEngine,
                protected string $dynamicCode
            ) {
                parent::__construct($scenarioEngine);
            }

            public function getProviderCode(): string
            {
                return $this->dynamicCode;
            }
        };
    }

    public function has(string $code): bool
    {
        return isset($this->providers[$code]) || str_starts_with($code, 'DEMO_') || str_starts_with($code, 'PROV_');
    }

    /**
     * @return array<string, ProviderInterface>
     */
    public function all(): array
    {
        $resolved = [];
        foreach (array_keys($this->providers) as $code) {
            $resolved[$code] = $this->get($code);
        }

        return $resolved;
    }
}
