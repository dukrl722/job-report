<?php

declare(strict_types = 1);

namespace Tests\Unit\Application\Ranking;

use JobFilter\Application\Ranking\InvalidRankingLimit;
use JobFilter\Application\Ranking\JobDescriptionSource;
use JobFilter\Application\Ranking\RankedTechnology;
use JobFilter\Application\Ranking\RankTechnologies;
use JobFilter\Application\Ranking\TechnologyRanking;
use JobFilter\Domain\Technology\CatalogTechnologyExtractor;
use JobFilter\Domain\Technology\Confidence;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyCatalog;
use JobFilter\Domain\Technology\TechnologyType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RankTechnologies::class)]
#[CoversClass(TechnologyRanking::class)]
#[CoversClass(RankedTechnology::class)]
#[CoversClass(InvalidRankingLimit::class)]
final class RankTechnologiesTest extends TestCase
{
    private RankTechnologies $rankTechnologies;

    #[\Override]
    protected function setUp(): void
    {
        $this->rankTechnologies = new RankTechnologies(new CatalogTechnologyExtractor(new TechnologyCatalog(
            new Technology('PHP', TechnologyType::Language),
            new Technology('Go', TechnologyType::Language, ['Golang']),
            new Technology('Rust', TechnologyType::Language),
            new Technology('Laravel', TechnologyType::Framework),
            new Technology('React', TechnologyType::Framework),
            new Technology('Spring', TechnologyType::Framework, ambiguous: ['Spring']),
        )));
    }

    /**
     * @param list<string> $descriptions
     */
    private function source(array $descriptions): JobDescriptionSource
    {
        return new readonly class ($descriptions) implements JobDescriptionSource {
            /**
             * @param list<string> $descriptions
             */
            public function __construct(private array $descriptions) {}

            #[\Override]
            public function descriptions(): iterable
            {
                yield from $this->descriptions;
            }
        };
    }

    /**
     * @param list<RankedTechnology> $ranked
     *
     * @return array<string, int>
     */
    private function counts(array $ranked): array
    {
        $counts = [];

        foreach ($ranked as $item) {
            $counts[$item->technology->name] = $item->jobPostings;
        }

        return $counts;
    }

    /**
     * @param list<string> $descriptions
     */
    private function rank(array $descriptions, Confidence $minimum = Confidence::Medium, int $limit = 10): TechnologyRanking
    {
        return $this->rankTechnologies->rank($this->source($descriptions), $minimum, $limit);
    }

    public function testCountsEachTechnologyOncePerJobDescription(): void
    {
        $ranking = $this->rank(['PHP, PHP 8 e Laravel', 'PHP']);

        self::assertSame(['PHP' => 2], $this->counts($ranking->languages));
        self::assertSame(['Laravel' => 1], $this->counts($ranking->frameworks));
    }

    public function testSeparatesLanguagesFromFrameworks(): void
    {
        $ranking = $this->rank(['React e Golang', 'Laravel']);

        self::assertSame(['Go' => 1], $this->counts($ranking->languages));
        self::assertSame(['Laravel' => 1, 'React' => 1], $this->counts($ranking->frameworks));
    }

    public function testOrdersByJobPostingsThenByName(): void
    {
        $ranking = $this->rank(['Rust', 'Rust e PHP', 'PHP e Go', 'Go']);

        self::assertSame(['Go' => 2, 'PHP' => 2, 'Rust' => 2], $this->counts($ranking->languages));

        $ranking = $this->rank(['Rust', 'Rust e PHP', 'Go']);

        self::assertSame(['Rust' => 2, 'Go' => 1, 'PHP' => 1], $this->counts($ranking->languages));
    }

    public function testLimitsEachListIndependently(): void
    {
        $ranking = $this->rank(['PHP Go Rust', 'PHP Go', 'PHP', 'React Laravel'], limit: 2);

        self::assertSame(['PHP' => 3, 'Go' => 2], $this->counts($ranking->languages));
        self::assertSame(['Laravel' => 1, 'React' => 1], $this->counts($ranking->frameworks));
    }

    public function testAppliesMinimumConfidence(): void
    {
        self::assertSame([], $this->rank(['experiência com spring'])->frameworks);
        self::assertSame(
            ['Spring' => 1],
            $this->counts($this->rank(['experiência com spring'], Confidence::Low)->frameworks),
        );
    }

    public function testCountsAnalyzedJobDescriptions(): void
    {
        $ranking = $this->rank(['PHP', 'Sem tecnologia nenhuma', 'Go']);

        self::assertSame(3, $ranking->analyzedJobDescriptions);
    }

    public function testSkipsDuplicateJobDescriptions(): void
    {
        $ranking = $this->rank(['PHP e Laravel', 'Go', 'PHP e Laravel', 'PHP e Laravel']);

        self::assertSame(2, $ranking->analyzedJobDescriptions);
        self::assertSame(2, $ranking->duplicateJobDescriptions);
        self::assertSame(['Go' => 1, 'PHP' => 1], $this->counts($ranking->languages));
        self::assertSame(['Laravel' => 1], $this->counts($ranking->frameworks));
    }

    public function testOnlyIdenticalTextsAreDuplicates(): void
    {
        $ranking = $this->rank(['PHP e Laravel', 'PHP e laravel', 'PHP e Laravel.']);

        self::assertSame(3, $ranking->analyzedJobDescriptions);
        self::assertSame(0, $ranking->duplicateJobDescriptions);
    }

    public function testEmptySourceProducesEmptyRanking(): void
    {
        $ranking = $this->rank([]);

        self::assertSame(0, $ranking->analyzedJobDescriptions);
        self::assertSame(0, $ranking->duplicateJobDescriptions);
        self::assertSame([], $ranking->languages);
        self::assertSame([], $ranking->frameworks);
    }

    public function testExposesMinimumConfidenceAndLimit(): void
    {
        $ranking = $this->rank(['PHP'], Confidence::High, 3);

        self::assertSame(Confidence::High, $ranking->minimumConfidence);
        self::assertSame(3, $ranking->limit);
    }

    public function testRejectsLimitBelowOne(): void
    {
        $this->expectException(InvalidRankingLimit::class);

        $this->rank(['PHP'], limit: 0);
    }
}
