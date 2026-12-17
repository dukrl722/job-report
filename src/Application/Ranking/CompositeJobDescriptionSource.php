<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

final readonly class CompositeJobDescriptionSource implements JobDescriptionSource
{
    /** @var list<JobDescriptionSource> */
    private array $sources;

    public function __construct(JobDescriptionSource ...$sources)
    {
        $this->sources = array_values($sources);
    }

    #[\Override]
    public function descriptions(): iterable
    {
        foreach ($this->sources as $source) {
            yield from $source->descriptions();
        }
    }
}
