<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final readonly class TechnologyMatch
{
    public function __construct(
        public Technology $technology,
        public Confidence $confidence,
        public string $matchedText,
    ) {}
}
