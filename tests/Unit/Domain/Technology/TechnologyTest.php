<?php

declare(strict_types = 1);

namespace Tests\Unit\Domain\Technology;

use JobFilter\Domain\Technology\InvalidTechnology;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Technology::class)]
#[CoversClass(InvalidTechnology::class)]
final class TechnologyTest extends TestCase
{
    public function testExposesNameAliasesAndExclusions(): void
    {
        $technology = new Technology('Angular', TechnologyType::Framework, ['Angular 2+'], ['AngularJS']);

        self::assertSame('Angular', $technology->name);
        self::assertSame(TechnologyType::Framework, $technology->type);
        self::assertSame(['Angular 2+'], $technology->aliases);
        self::assertSame(['AngularJS'], $technology->excludes);
        self::assertSame([], $technology->ambiguous);
    }

    public function testTrimsWhitespace(): void
    {
        $technology = new Technology('  Go ', TechnologyType::Language, [' Golang  '], [' Gopher ']);

        self::assertSame('Go', $technology->name);
        self::assertSame(['Golang'], $technology->aliases);
        self::assertSame(['Gopher'], $technology->excludes);
    }

    public function testTermsIncludeNameAndAliasesWithoutCaseDuplicates(): void
    {
        $technology = new Technology('NumPy', TechnologyType::Framework, ['np', 'Numpy']);

        self::assertSame(['NumPy', 'np'], $technology->terms());
    }

    public function testTermsIncludeAllAliases(): void
    {
        $technology = new Technology('Vue', TechnologyType::Framework, ['Vue.js', 'VueJS']);

        self::assertSame(['Vue', 'Vue.js', 'VueJS'], $technology->terms());
    }

    public function testCaseInsensitiveDuplicateConsidersAccentedLetters(): void
    {
        $technology = new Technology('Ñandu', TechnologyType::Language, ['ÑANDU', 'ñandu']);

        self::assertSame(['Ñandu'], $technology->terms());
    }

    public function testIgnoresAliasesWithoutLetterOrDigit(): void
    {
        $technology = new Technology('jQuery', TechnologyType::Framework, ['JQuery', '$']);

        self::assertSame(['jQuery'], $technology->terms());
    }

    #[DataProvider('invalidNames')]
    public function testRejectsEmptyName(string $name): void
    {
        $this->expectException(InvalidTechnology::class);

        new Technology($name, TechnologyType::Language);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace only' => ['   '];
        yield 'no letter or digit' => ['$'];
    }

    public function testRejectsEmptyAlias(): void
    {
        $this->expectException(InvalidTechnology::class);
        $this->expectExceptionMessage('Vue');

        new Technology('Vue', TechnologyType::Framework, ['Vue.js', ' ']);
    }

    public function testExposesAmbiguousTerms(): void
    {
        $technology = new Technology('Next.js', TechnologyType::Framework, ['NextJS', 'Next'], ambiguous: ['Next']);

        self::assertSame(['Next'], $technology->ambiguous);
        self::assertTrue($technology->isAmbiguous('Next'));
        self::assertFalse($technology->isAmbiguous('NextJS'));
        self::assertFalse($technology->isAmbiguous('next'));
    }

    public function testNameCanAlsoBeAmbiguous(): void
    {
        $technology = new Technology('Go', TechnologyType::Language, ['Golang'], ambiguous: [' Go ']);

        self::assertTrue($technology->isAmbiguous('Go'));
    }

    public function testRejectsAmbiguousTermThatIsNeitherNameNorAlias(): void
    {
        $this->expectException(InvalidTechnology::class);
        $this->expectExceptionMessage('Solid');

        new Technology('Go', TechnologyType::Language, ['Golang'], ambiguous: ['Solid']);
    }

    public function testRejectsEmptyExclusion(): void
    {
        $this->expectException(InvalidTechnology::class);

        new Technology('Angular', TechnologyType::Framework, [], ['']);
    }
}
