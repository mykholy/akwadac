<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Catalog\Models\Product;
use App\Domain\Providers\DataTransferObjects\RoutingDecision;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\ProviderProduct;

class RoutingEngine
{
    public function __construct(
        protected CandidateFilter $filter,
        protected CandidateScorer $scorer
    ) {}

    /**
     * Build routing candidates, evaluate eligibility filters, and score/rank candidates.
     */
    public function route(
        Product $product,
        ProviderEnvironment $environment = ProviderEnvironment::DEMO
    ): RoutingDecision {
        // Fetch all provider mappings for this product
        $providerProducts = ProviderProduct::with(['provider.latestHealthMetric'])
            ->where('product_id', $product->id)
            ->get();

        $eligibleItems = [];
        $rejectedCandidates = [];

        foreach ($providerProducts as $providerProduct) {
            $provider = $providerProduct->provider;
            if (! $provider) {
                continue;
            }

            $result = $this->filter->evaluate($provider, $providerProduct, $product, $environment);

            if ($result->isEligible) {
                $eligibleItems[] = [
                    'provider' => $provider,
                    'providerProduct' => $providerProduct,
                ];
            } else {
                $rejectedCandidates[] = [
                    'provider_id' => $provider->id,
                    'provider_code' => $provider->code,
                    'provider_name' => $provider->name,
                    'reason' => $result->rejectionReason ?? 'غير مؤهل لأسباب تشغيلية.',
                ];
            }
        }

        $rankedCandidates = $this->scorer->scoreAndRank($eligibleItems);
        $selectedCandidate = $rankedCandidates[0] ?? null;

        return new RoutingDecision(
            selectedCandidate: $selectedCandidate,
            eligibleCandidates: $rankedCandidates,
            rejectedCandidates: $rejectedCandidates,
            weights: $this->scorer->getWeights()
        );
    }
}
