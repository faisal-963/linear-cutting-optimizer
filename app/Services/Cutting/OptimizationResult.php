<?php

namespace App\Services\Cutting;

/** The complete answer of one optimisation run: one ProfileResult per profile. */
final class OptimizationResult
{
    use SummarisesBars;

    /** @param  list<ProfileResult>  $profiles */
    public function __construct(
        public readonly CuttingSettings $settings,
        public readonly array $profiles,
    ) {}

    public function bars(): array
    {
        return array_merge(...array_map(fn (ProfileResult $profile) => $profile->bars(), $this->profiles));
    }

    public function profile(string $name): ?ProfileResult
    {
        foreach ($this->profiles as $profile) {
            if (strcasecmp($profile->profile, $name) === 0) {
                return $profile;
            }
        }

        return null;
    }
}
