<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

use JobFilter\Domain\Technology\Technology;

final readonly class RankedTechnology
{
    public function __construct(
        public Technology $technology,
        public int $jobPostings,
    ) {}
}
