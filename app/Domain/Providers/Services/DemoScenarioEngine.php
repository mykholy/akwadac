<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Providers\Enums\DemoScenario;
use App\Domain\Providers\Enums\ProviderResultStatus;
use Illuminate\Support\Str;

class DemoScenarioEngine
{
    protected static ?DemoScenario $forcedScenario = null;

    /**
     * @var array<string, DemoScenario>
     */
    protected static array $configuredScenarios = [];

    public static function forceScenario(?DemoScenario $scenario): void
    {
        self::$forcedScenario = $scenario;
    }

    public static function setScenarioFor(string $providerCode, string $sku, DemoScenario $scenario): void
    {
        self::$configuredScenarios["{$providerCode}:{$sku}"] = $scenario;
    }

    public static function reset(): void
    {
        self::$forcedScenario = null;
        self::$configuredScenarios = [];
    }

    /**
     * Determine active scenario for provider & SKU deterministically.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function determineScenario(string $providerCode, string $sku, array $metadata = []): DemoScenario
    {
        if (self::$forcedScenario !== null) {
            return self::$forcedScenario;
        }

        $key = "{$providerCode}:{$sku}";
        if (isset(self::$configuredScenarios[$key])) {
            return self::$configuredScenarios[$key];
        }

        // Check if metadata specifies scenario (e.g. seeded special products)
        if (isset($metadata['scenario'])) {
            $scenarioStr = (string) $metadata['scenario'];
            foreach (DemoScenario::cases() as $case) {
                if (strcasecmp($case->value, $scenarioStr) === 0 || strcasecmp($case->name, $scenarioStr) === 0) {
                    return $case;
                }
            }
        }

        if (isset($metadata['special']) && $metadata['special'] === 'A_OUT_OF_STOCK' && $providerCode === 'DEMO_A') {
            return DemoScenario::OUT_OF_STOCK;
        }

        return DemoScenario::NORMAL_SUCCESS;
    }

    /**
     * Map scenario to ProviderResultStatus.
     */
    public function mapScenarioToStatus(DemoScenario $scenario): ProviderResultStatus
    {
        return match ($scenario) {
            DemoScenario::NORMAL_SUCCESS, DemoScenario::SLOW_SUCCESS => ProviderResultStatus::SUCCESS,
            DemoScenario::PENDING_THEN_SUCCESS => ProviderResultStatus::PENDING,
            DemoScenario::OUT_OF_STOCK => ProviderResultStatus::OUT_OF_STOCK,
            DemoScenario::CONFIRMED_FAILURE => ProviderResultStatus::FAILED,
            DemoScenario::TIMEOUT_UNKNOWN => ProviderResultStatus::UNKNOWN,
            DemoScenario::PROVIDER_UNAVAILABLE => ProviderResultStatus::UNAVAILABLE,
        };
    }

    /**
     * Generate clear demo voucher credentials.
     *
     * @return array{code: string, serial: string}
     */
    public function generateDemoVoucher(string $prefix = 'DEMO'): array
    {
        $cleanPrefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', $prefix) ?: 'DEMO');
        $segment1 = strtoupper(Str::random(4));
        $segment2 = strtoupper(Str::random(4));
        $segment3 = strtoupper(Str::random(4));

        return [
            'code' => "{$cleanPrefix}-{$segment1}-{$segment2}-{$segment3}",
            'serial' => 'SN-'.date('ymd').'-'.mt_rand(100000, 999999),
        ];
    }
}
