<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Providers\DataTransferObjects\RoutingCandidate;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;

class CandidateScorer
{
    /**
     * @var array<string, float>
     */
    protected array $weights;

    /**
     * @param  array<string, float>|null  $weights
     */
    public function __construct(?array $weights = null)
    {
        $this->weights = $weights ?? [
            'cost' => 45.0,
            'success_rate' => 25.0,
            'latency' => 10.0,
            'balance_confidence' => 10.0,
            'priority' => 10.0,
        ];
    }

    /**
     * @return array<string, float>
     */
    public function getWeights(): array
    {
        return $this->weights;
    }

    /**
     * Score and rank candidate providers.
     *
     * @param  array<int, array{provider: Provider, providerProduct: ProviderProduct}>  $items
     * @return array<int, RoutingCandidate>
     */
    public function scoreAndRank(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        // Calculate min and max cost for normalization
        $costs = array_map(fn ($item) => (float) ProviderCostConverter::convert($item['providerProduct']->costMoney())->amount, $items);
        $minCost = min($costs);
        $maxCost = max($costs);

        $candidates = [];

        foreach ($items as $item) {
            /** @var Provider $provider */
            $provider = $item['provider'];
            /** @var ProviderProduct $providerProduct */
            $providerProduct = $item['providerProduct'];

            $cost = (float) ProviderCostConverter::convert($providerProduct->costMoney())->amount;
            $nativeCost = (float) $providerProduct->provider_cost;
            $health = $provider->latestHealthMetric;

            // 1. Cost Score (0 - 100)
            if ($maxCost === $minCost) {
                $costScore = 100.0;
            } else {
                $costScore = round(100.0 * ($maxCost - $cost) / ($maxCost - $minCost), 2);
            }

            // 2. Success Rate Score (0 - 100)
            $rollingSuccess = $health ? (float) $health->success_rate_rolling : 1.0;
            $successScore = round(max(0.0, min(100.0, $rollingSuccess * 100.0)), 2);

            // 3. Latency Score (0 - 100)
            $latency = $health?->latency_ms_p50 ?? 120;
            if ($latency <= 100) {
                $latencyScore = 100.0;
            } elseif ($latency >= 2000) {
                $latencyScore = 0.0;
            } else {
                $latencyScore = round(100.0 * (1.0 - (($latency - 100) / 1900.0)), 2);
            }

            // 4. Balance Confidence Score (0 - 100)
            $balanceSnapshot = $health?->balance_snapshot !== null ? (float) $health->balance_snapshot : null;
            if ($balanceSnapshot !== null) {
                if ($balanceSnapshot >= $nativeCost * 10) {
                    $balanceScore = 100.0;
                } elseif ($balanceSnapshot >= $nativeCost) {
                    $balanceScore = 80.0;
                } else {
                    $balanceScore = 30.0;
                }
            } else {
                $balanceScore = 90.0; // default confidence
            }

            // 5. Manual Priority Score (0 - 100)
            // Product-specific priority in metadata overrides provider-level priority if present
            $metaPriority = $providerProduct->provider_metadata['priority'] ?? null;
            $priorityVal = $metaPriority !== null ? (int) $metaPriority : $provider->manual_priority;

            $priorityScore = round(max(0.0, min(100.0, $priorityVal * 10.0)), 2);

            // Weighted Total Score
            $totalScore = round(
                (($this->weights['cost'] * $costScore)
                + ($this->weights['success_rate'] * $successScore)
                + ($this->weights['latency'] * $latencyScore)
                + ($this->weights['balance_confidence'] * $balanceScore)
                + ($this->weights['priority'] * $priorityScore)) / 100.0,
                2
            );

            $breakdown = [
                'cost_score' => $costScore,
                'success_rate_score' => $successScore,
                'latency_score' => $latencyScore,
                'balance_confidence_score' => $balanceScore,
                'priority_score' => $priorityScore,
            ];

            $candidates[] = new RoutingCandidate(
                provider: $provider,
                providerProduct: $providerProduct,
                score: $totalScore,
                scoreBreakdown: $breakdown
            );
        }

        // Sort descending by score
        usort($candidates, fn (RoutingCandidate $a, RoutingCandidate $b) => $b->score <=> $a->score);

        return $candidates;
    }
}
