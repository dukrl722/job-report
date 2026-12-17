<?php

declare(strict_types = 1);

namespace Tests\Unit\Application\Ranking;

use JobFilter\Application\Ranking\CompositeJobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionSource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompositeJobDescriptionSource::class)]
final class CompositeJobDescriptionSourceTest extends TestCase
{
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

    public function testYieldsDescriptionsOfEverySourceInOrder(): void
    {
        $composite = new CompositeJobDescriptionSource($this->source(['A', 'B']), $this->source([]), $this->source(['C', 'A']));

        self::assertSame(['A', 'B', 'C', 'A'], iterator_to_array($composite->descriptions(), false));
    }

    public function testWithoutSourcesYieldsNothing(): void
    {
        self::assertSame([], iterator_to_array(new CompositeJobDescriptionSource()->descriptions(), false));
    }
}
