<?php

declare(strict_types = 1);

namespace Tests\Feature\Infrastructure\Technology;

use JobFilter\Domain\Technology\CatalogTechnologyExtractor;
use JobFilter\Domain\Technology\Confidence;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyMatch;
use JobFilter\Domain\Technology\TechnologyType;
use JobFilter\Infrastructure\Technology\CatalogLoadFailed;
use JobFilter\Infrastructure\Technology\JsonTechnologyCatalogLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(JsonTechnologyCatalogLoader::class)]
#[CoversClass(CatalogLoadFailed::class)]
final class JsonTechnologyCatalogLoaderTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../Fixtures';

    private const string REFERENCE = __DIR__ . '/../../../../reference.json';

    private JsonTechnologyCatalogLoader $loader;

    /** @var list<string> */
    private array $temporaryFiles = [];

    #[\Override]
    protected function setUp(): void
    {
        $this->loader = new JsonTechnologyCatalogLoader();
    }

    #[\Override]
    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaryFiles);
    }

    private function temporaryFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'catalog');
        self::assertIsString($path);
        file_put_contents($path, $contents);
        $this->temporaryFiles[] = $path;

        return $path;
    }

    public function testLoadsNameVariantsExclusionsAndAmbiguousTerms(): void
    {
        $catalog = $this->loader->load(self::FIXTURES . '/catalog.json');

        self::assertEquals(
            [
                new Technology('Angular', TechnologyType::Framework, ['Angular 2+'], ['AngularJS']),
                new Technology('Go', TechnologyType::Language, ['Golang'], ambiguous: ['Go']),
            ],
            $catalog->technologies,
        );
    }

    public function testFailsWhenFileDoesNotExist(): void
    {
        $this->expectException(CatalogLoadFailed::class);
        $this->expectExceptionMessage('missing.json');

        (void) $this->loader->load(self::FIXTURES . '/missing.json');
    }

    public function testFailsWhenJsonIsInvalid(): void
    {
        $this->expectException(CatalogLoadFailed::class);

        (void) $this->loader->load($this->temporaryFile('[{"name": "PHP",'));
    }

    #[DataProvider('invalidFormats')]
    public function testFailsWhenFormatIsInvalid(string $json): void
    {
        $this->expectException(CatalogLoadFailed::class);

        (void) $this->loader->load($this->temporaryFile($json));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidFormats(): iterable
    {
        yield 'root is not a list' => ['{"name": "PHP", "type": "language"}'];
        yield 'item is not an object' => ['["PHP"]'];
        yield 'missing name' => ['[{"type": "language", "variants": []}]'];
        yield 'name is not a string' => ['[{"name": 1, "type": "language"}]'];
        yield 'missing type' => ['[{"name": "PHP"}]'];
        yield 'type is not a string' => ['[{"name": "PHP", "type": 1}]'];
        yield 'unknown type' => ['[{"name": "PHP", "type": "library"}]'];
        yield 'variants is not a list' => ['[{"name": "PHP", "type": "language", "variants": "PHP8"}]'];
        yield 'variant is not a string' => ['[{"name": "PHP", "type": "language", "variants": [8]}]'];
        yield 'excludes is not a list' => ['[{"name": "PHP", "type": "language", "excludes": "x"}]'];
        yield 'exclude is not a string' => ['[{"name": "PHP", "type": "language", "excludes": [1]}]'];
        yield 'ambiguous is not a list' => ['[{"name": "PHP", "type": "language", "ambiguous": "PHP"}]'];
        yield 'ambiguous is not a string' => ['[{"name": "PHP", "type": "language", "ambiguous": [1]}]'];
        yield 'ambiguous outside terms' => ['[{"name": "PHP", "type": "language", "ambiguous": ["Go"]}]'];
        yield 'term repeated across technologies' => ['[{"name": "PHP", "type": "language"}, {"name": "Hack", "type": "language", "variants": ["php"]}]'];
        yield 'empty name' => ['[{"name": "", "type": "language"}]'];
        yield 'empty list' => ['[]'];
    }

    public function testVariantsExcludesAndAmbiguousAreOptional(): void
    {
        $catalog = $this->loader->load($this->temporaryFile('[{"name": "PHP", "type": "language"}]'));

        self::assertEquals([new Technology('PHP', TechnologyType::Language)], $catalog->technologies);
    }

    public function testLoadsProjectReferenceFile(): void
    {
        $extractor = new CatalogTechnologyExtractor($this->loader->load(self::REFERENCE));

        $matches = [];

        foreach ($extractor->extract(
            'Vaga em Porto Alegre/RS. Requisitos: Vue3, NodeJS 20, Java Script, TypeScript, C/C++, Golang, '
            . 'Redux, VB .NET e AngularJS legado. Princípios SOLID e Clean Code. '
            . 'Diferencial: Docker, R, Tailwind, Spring e next steps. Benefícios: V.R. e licença Lua de Mel.',
        ) as $match) {
            $matches[$match->technology->name] = $match->confidence;
        }

        self::assertSame(
            [
                'Rust' => Confidence::Low,
                'Vue' => Confidence::High,
                'Node.js' => Confidence::High,
                'JavaScript' => Confidence::High,
                'TypeScript' => Confidence::High,
                'C' => Confidence::High,
                'C++' => Confidence::High,
                'Go' => Confidence::High,
                'Redux' => Confidence::High,
                'Visual Basic' => Confidence::High,
                'R' => Confidence::High,
                'Tailwind CSS' => Confidence::High,
                'Spring' => Confidence::Medium,
                'Next.js' => Confidence::Low,
            ],
            $matches,
        );
    }

    public function testReferenceFileFilteredByMediumConfidence(): void
    {
        $extractor = new CatalogTechnologyExtractor($this->loader->load(self::REFERENCE));

        $names = array_map(
            static fn(TechnologyMatch $match): string => $match->technology->name,
            $extractor->extract('Porto Alegre/RS, princípios SOLID, next steps, Spring e Laravel', Confidence::Medium),
        );

        self::assertSame(['Spring', 'Laravel'], $names);
    }
}
