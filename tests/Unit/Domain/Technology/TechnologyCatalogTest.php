<?php

declare(strict_types = 1);

namespace Tests\Unit\Domain\Technology;

use JobFilter\Domain\Technology\InvalidCatalog;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyCatalog;
use JobFilter\Domain\Technology\TechnologyType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TechnologyCatalog::class)]
#[CoversClass(InvalidCatalog::class)]
final class TechnologyCatalogTest extends TestCase
{
    public function testKeepsTechnologiesInOrder(): void
    {
        $php = new Technology('PHP', TechnologyType::Language);
        $go = new Technology('Go', TechnologyType::Language, ['Golang']);

        $catalog = new TechnologyCatalog($php, $go);

        self::assertSame([$php, $go], $catalog->technologies);
    }

    public function testNormalizesNamedArgumentsIntoList(): void
    {
        $php = new Technology('PHP', TechnologyType::Language);

        $catalog = new TechnologyCatalog(...['php' => $php]);

        self::assertSame([$php], $catalog->technologies);
    }

    public function testDuplicateAcrossTechnologiesConsidersAccentedLetters(): void
    {
        $this->expectException(InvalidCatalog::class);

        new TechnologyCatalog(new Technology('Ñandu', TechnologyType::Language), new Technology('Outro', TechnologyType::Language, ['ÑANDU']));
    }

    public function testRejectsEmptyCatalog(): void
    {
        $this->expectException(InvalidCatalog::class);

        new TechnologyCatalog();
    }

    public function testRejectsTermRepeatedAcrossTechnologies(): void
    {
        $this->expectException(InvalidCatalog::class);
        $this->expectExceptionMessage('ts');

        new TechnologyCatalog(
            new Technology('TypeScript', TechnologyType::Language, ['TS']),
            new Technology('TeamSpeak', TechnologyType::Framework, ['ts']),
        );
    }
}
