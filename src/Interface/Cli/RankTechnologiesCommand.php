<?php

declare(strict_types = 1);

namespace JobFilter\Interface\Cli;

use JobFilter\Application\Ranking\CompositeJobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionsUnavailable;
use JobFilter\Application\Ranking\RankedTechnology;
use JobFilter\Application\Ranking\RankTechnologies;
use JobFilter\Application\Ranking\TechnologyRanking;
use JobFilter\Domain\Technology\Confidence;

final readonly class RankTechnologiesCommand
{
    private const string USAGE = 'Usage: bin/job-filter <dataset.xlsx|directory>... [--limit=10] [--min-confidence=medium]';

    private const int DEFAULT_LIMIT = 10;

    /**
     * @param \Closure(string): JobDescriptionSource $sourceFactory
     */
    public function __construct(
        private RankTechnologies $rankTechnologies,
        private \Closure $sourceFactory,
    ) {}

    /**
     * @param list<string> $arguments
     */
    #[\NoDiscard]
    public function run(array $arguments): CommandResult
    {
        $paths = [];
        $limit = self::DEFAULT_LIMIT;
        $minimum = Confidence::Medium;

        foreach ($arguments as $argument) {
            if (!str_starts_with($argument, '--')) {
                $paths[] = $argument;

                continue;
            }

            [$option, $value] = explode('=', $argument, 2) + [1 => ''];

            switch ($option) {
                case '--limit':
                    if (!ctype_digit($value) || (int) $value < 1) {
                        return CommandResult::failure('--limit must be a positive integer.');
                    }

                    $limit = (int) $value;

                    break;
                case '--min-confidence':
                    $minimum = Confidence::tryFrom($value);

                    if ($minimum === null) {
                        return CommandResult::failure(sprintf(
                            '--min-confidence must be one of: %s.',
                            implode(', ', array_column(Confidence::cases(), 'value')),
                        ));
                    }

                    break;
                default:
                    return CommandResult::failure('Unknown option: ' . $argument);
            }
        }

        if ($paths === []) {
            return CommandResult::failure(self::USAGE);
        }

        try {
            $source = new CompositeJobDescriptionSource(...array_map($this->sourceFactory, $paths));
            $ranking = $this->rankTechnologies->rank($source, $minimum, $limit);
        } catch (JobDescriptionsUnavailable $exception) {
            return CommandResult::failure($exception->getMessage());
        }

        return CommandResult::success($this->render($ranking));
    }

    private function render(TechnologyRanking $ranking): string
    {
        return implode("\n", [
            'Analyzed job descriptions: ' . $ranking->analyzedJobDescriptions,
            'Duplicate job descriptions skipped: ' . $ranking->duplicateJobDescriptions,
            'Minimum confidence: ' . $ranking->minimumConfidence->value,
            '',
            sprintf('Top %d languages', $ranking->limit),
            ...$this->rows($ranking->languages),
            '',
            sprintf('Top %d frameworks', $ranking->limit),
            ...$this->rows($ranking->frameworks),
        ]) . "\n";
    }

    /**
     * @param list<RankedTechnology> $ranked
     *
     * @return list<string>
     */
    private function rows(array $ranked): array
    {
        if ($ranked === []) {
            return ['  (none)'];
        }

        $nameWidth = max(array_map(static fn(RankedTechnology $item): int => mb_strlen($item->technology->name), $ranked));
        $positionWidth = strlen((string) count($ranked));

        return array_map(
            static fn(RankedTechnology $item, int $index): string => sprintf(
                '  %s. %s  %d',
                str_pad((string) ($index + 1), $positionWidth, ' ', STR_PAD_LEFT),
                mb_str_pad($item->technology->name, $nameWidth),
                $item->jobPostings,
            ),
            $ranked,
            array_keys($ranked),
        );
    }
}
