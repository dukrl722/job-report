<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

interface TechnologyExtractor
{
    /**
     * @return list<TechnologyMatch>
     *
     * @throws ExtractionFailed
     */
    #[\NoDiscard]
    public function extract(string $text, Confidence $minimum = Confidence::Low): array;
}
