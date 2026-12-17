<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

use JobFilter\Domain\Technology\Confidence;

final readonly class TechnologyRanking
{
    /**
     * @param list<RankedTechnology> $languages
     * @param list<RankedTechnology> $frameworks
     */
    public function __construct(
        public int $analyzedJobDescriptions,
        public int $duplicateJobDescriptions,
        public Confidence $minimumConfidence,
        public int $limit,
        public array $languages,
        public array $frameworks,
    ) {}
}
