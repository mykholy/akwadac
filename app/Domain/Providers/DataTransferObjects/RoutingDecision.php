<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

final class RoutingDecision
{
    /**
     * @param  array<int, RoutingCandidate>  $eligibleCandidates
     * @param  array<int, array{provider_id: string, provider_code: string, provider_name: string, reason: string}>  $rejectedCandidates
     * @param  array<string, float|int>  $weights
     */
    public function __construct(
        public readonly ?RoutingCandidate $selectedCandidate,
        public readonly array $eligibleCandidates,
        public readonly array $rejectedCandidates,
        public readonly array $weights = []
    ) {}

    public function hasCandidate(): bool
    {
        return $this->selectedCandidate !== null;
    }

    /**
     * @return array<int, RoutingCandidate>
     */
    public function getFailoverCandidates(): array
    {
        if (count($this->eligibleCandidates) <= 1) {
            return [];
        }

        return array_slice($this->eligibleCandidates, 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditPayload(): array
    {
        return [
            'selected_provider' => $this->selectedCandidate ? [
                'id' => $this->selectedCandidate->provider->id,
                'code' => $this->selectedCandidate->provider->code,
                'name' => $this->selectedCandidate->provider->name,
                'score' => $this->selectedCandidate->score,
                'score_breakdown' => $this->selectedCandidate->scoreBreakdown,
                'cost' => $this->selectedCandidate->providerCost()->amount,
            ] : null,
            'eligible_count' => count($this->eligibleCandidates),
            'candidates' => array_map(fn (RoutingCandidate $c) => [
                'provider_code' => $c->provider->code,
                'score' => $c->score,
                'cost' => $c->providerCost()->amount,
                'breakdown' => $c->scoreBreakdown,
            ], $this->eligibleCandidates),
            'rejected_count' => count($this->rejectedCandidates),
            'rejected' => $this->rejectedCandidates,
            'weights' => $this->weights,
        ];
    }
}
