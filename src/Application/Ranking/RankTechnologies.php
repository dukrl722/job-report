<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

use JobFilter\Domain\Technology\Confidence;
use JobFilter\Domain\Technology\TechnologyExtractor;
use JobFilter\Domain\Technology\TechnologyType;

final readonly class RankTechnologies
{
    public function __construct(private TechnologyExtractor $extractor) {}

    #[\NoDiscard]
    public function rank(JobDescriptionSource $source, Confidence $minimum, int $limit): TechnologyRanking
    {
        if ($limit < 1) {
            throw InvalidRankingLimit::belowOne($limit);
        }

        $analyzed = 0;
        $duplicates = 0;

        /** @var array<string, true> $seen */
        $seen = [];

        /** @var array<string, RankedTechnology> $ranked */
        $ranked = [];

        foreach ($source->descriptions() as $description) {
            $fingerprint = hash('xxh128', $description);

            if (isset($seen[$fingerprint])) {
                $duplicates++;

                continue;
            }

            $seen[$fingerprint] = true;
            $analyzed++;

            foreach ($this->extractor->extract($description, $minimum) as $match) {
                $name = $match->technology->name;
                $jobPostings = isset($ranked[$name]) ? $ranked[$name]->jobPostings : 0;
                $ranked[$name] = new RankedTechnology($match->technology, $jobPostings + 1);
            }
        }

        $ordered = array_values($ranked);
        usort(
            $ordered,
            static fn(RankedTechnology $a, RankedTechnology $b): int
                => [$b->jobPostings, $a->technology->name] <=> [$a->jobPostings, $b->technology->name],
        );

        return new TechnologyRanking(
            $analyzed,
            $duplicates,
            $minimum,
            $limit,
            $this->top($ordered, TechnologyType::Language, $limit),
            $this->top($ordered, TechnologyType::Framework, $limit),
        );
    }

    /**
     * @param list<RankedTechnology> $ordered
     *
     * @return list<RankedTechnology>
     */
    private function top(array $ordered, TechnologyType $type, int $limit): array
    {
        return $ordered
            |> (static fn(array $items): array => array_filter(
                $items,
                static fn(RankedTechnology $item): bool => $item->technology->type === $type,
            ))
            |> (static fn(array $items): array => array_slice($items, 0, $limit));
    }
}
