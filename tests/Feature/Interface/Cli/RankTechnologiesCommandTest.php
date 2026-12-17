<?php

declare(strict_types = 1);

namespace Tests\Feature\Interface\Cli;

use JobFilter\Application\Ranking\CompositeJobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionsUnavailable;
use JobFilter\Application\Ranking\RankTechnologies;
use JobFilter\Domain\Technology\CatalogTechnologyExtractor;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyCatalog;
use JobFilter\Domain\Technology\TechnologyType;
use JobFilter\Interface\Cli\CommandResult;
use JobFilter\Interface\Cli\RankTechnologiesCommand;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(RankTechnologiesCommand::class)]
#[CoversClass(CommandResult::class)]
#[CoversClass(CompositeJobDescriptionSource::class)]
final class RankTechnologiesCommandTest extends TestCase
{
    private const array DESCRIPTIONS = [
        'PHP, Laravel e React',
        'PHP com Laravel',
        'Golang e React Native',
        'experiência com spring',
        'Sem tecnologia',
    ];

    /** @var list<string> */
    private array $requestedPaths = [];

    private function source(): JobDescriptionSource
    {
        return new readonly class (self::DESCRIPTIONS) implements JobDescriptionSource {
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

    private function command(Technology ...$technologies): RankTechnologiesCommand
    {
        $catalog = $technologies === [] ? new TechnologyCatalog(
            new Technology('PHP', TechnologyType::Language),
            new Technology('Go', TechnologyType::Language, ['Golang']),
            new Technology('Laravel', TechnologyType::Framework),
            new Technology('React', TechnologyType::Framework),
            new Technology('React Native', TechnologyType::Framework),
            new Technology('Spring', TechnologyType::Framework, ambiguous: ['Spring']),
        ) : new TechnologyCatalog(...$technologies);

        return new RankTechnologiesCommand(
            new RankTechnologies(new CatalogTechnologyExtractor($catalog)),
            function (string $path): JobDescriptionSource {
                $this->requestedPaths[] = $path;

                if ($path === 'broken.xlsx') {
                    throw new JobDescriptionsUnavailable('Unable to read the dataset "broken.xlsx".');
                }

                return $this->source();
            },
        );
    }

    public function testPrintsTopLanguagesAndFrameworks(): void
    {
        $result = $this->command()->run(['dataset.xlsx']);

        self::assertSame(0, $result->exitCode);
        self::assertSame('', $result->errors);
        self::assertSame(['dataset.xlsx'], $this->requestedPaths);
        self::assertSame(
            <<<'TEXT'
                Analyzed job descriptions: 5
                Duplicate job descriptions skipped: 0
                Minimum confidence: medium

                Top 10 languages
                  1. PHP  2
                  2. Go   1

                Top 10 frameworks
                  1. Laravel       2
                  2. React         1
                  3. React Native  1

                TEXT,
            $result->output,
        );
    }

    public function testAcceptsLimitAndMinimumConfidence(): void
    {
        $result = $this->command()->run(['dataset.xlsx', '--limit=1', '--min-confidence=low']);

        self::assertSame(0, $result->exitCode);
        self::assertSame(
            <<<'TEXT'
                Analyzed job descriptions: 5
                Duplicate job descriptions skipped: 0
                Minimum confidence: low

                Top 1 languages
                  1. PHP  2

                Top 1 frameworks
                  1. Laravel  2

                TEXT,
            $result->output,
        );
    }

    public function testCombinesSeveralDatasetsAndSkipsDuplicates(): void
    {
        $result = $this->command()->run(['glassdoor.xlsx', 'datasets', '--limit=1']);

        self::assertSame(0, $result->exitCode);
        self::assertSame(['glassdoor.xlsx', 'datasets'], $this->requestedPaths);
        self::assertSame(
            <<<'TEXT'
                Analyzed job descriptions: 5
                Duplicate job descriptions skipped: 5
                Minimum confidence: medium

                Top 1 languages
                  1. PHP  2

                Top 1 frameworks
                  1. Laravel  2

                TEXT,
            $result->output,
        );
    }

    public function testPrintsPlaceholderWhenNoTechnologyIsFound(): void
    {
        $result = $this->command(new Technology('COBOL', TechnologyType::Language))->run(['dataset.xlsx']);

        self::assertSame(0, $result->exitCode);
        self::assertStringEndsWith("Top 10 languages\n  (none)\n\nTop 10 frameworks\n  (none)\n", $result->output);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArguments')]
    public function testRejectsInvalidArguments(array $arguments, string $expectedError): void
    {
        $result = $this->command()->run($arguments);

        self::assertSame(1, $result->exitCode);
        self::assertSame('', $result->output);
        self::assertStringContainsString($expectedError, $result->errors);
        self::assertSame([], $this->requestedPaths);
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function invalidArguments(): iterable
    {
        $usage = 'Usage: bin/job-filter <dataset.xlsx|directory>... [--limit=10] [--min-confidence=medium]';

        yield 'missing dataset' => [[], $usage];
        yield 'only options' => [['--limit=5'], $usage];
        yield 'unknown option' => [['dataset.xlsx', '--verbose'], 'Unknown option: --verbose'];
        yield 'limit is not a number' => [['dataset.xlsx', '--limit=ten'], '--limit must be a positive integer.'];
        yield 'limit is zero' => [['dataset.xlsx', '--limit=0'], '--limit must be a positive integer.'];
        yield 'unknown confidence' => [['dataset.xlsx', '--min-confidence=certain'], '--min-confidence must be one of: high, medium, low.'];
    }

    public function testReportsUnavailableDataset(): void
    {
        $result = $this->command()->run(['dataset.xlsx', 'broken.xlsx']);

        self::assertSame(1, $result->exitCode);
        self::assertSame('', $result->output);
        self::assertSame("Unable to read the dataset \"broken.xlsx\".\n", $result->errors);
    }
}
