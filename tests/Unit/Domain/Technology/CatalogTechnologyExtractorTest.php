<?php

declare(strict_types = 1);

namespace Tests\Unit\Domain\Technology;

use JobFilter\Domain\Technology\CatalogTechnologyExtractor;
use JobFilter\Domain\Technology\Confidence;
use JobFilter\Domain\Technology\ExtractionFailed;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyCatalog;
use JobFilter\Domain\Technology\TechnologyMatch;
use JobFilter\Domain\Technology\TechnologyType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CatalogTechnologyExtractor::class)]
#[CoversClass(TechnologyMatch::class)]
#[CoversClass(Confidence::class)]
#[CoversClass(ExtractionFailed::class)]
final class CatalogTechnologyExtractorTest extends TestCase
{
    private CatalogTechnologyExtractor $extractor;

    #[\Override]
    protected function setUp(): void
    {
        $this->extractor = new CatalogTechnologyExtractor(new TechnologyCatalog(
            new Technology('JavaScript', TechnologyType::Language, ['JS', 'ECMAScript', 'ES6']),
            new Technology('TypeScript', TechnologyType::Language, ['TS'], ambiguous: ['TS']),
            new Technology('Java', TechnologyType::Language, ['Java SE', 'JDK']),
            new Technology('Python', TechnologyType::Language, ['Py', 'Python3', 'Python 3'], ambiguous: ['Py']),
            new Technology('C#', TechnologyType::Language, ['CSharp', 'C Sharp', 'C-Sharp', 'CS'], ambiguous: ['CS']),
            new Technology('C++', TechnologyType::Language, ['CPP', 'C plus plus']),
            new Technology('C', TechnologyType::Language, ['ANSI C', 'C99']),
            new Technology('R', TechnologyType::Language, ['R lang', 'GNU R']),
            new Technology('Objective-C', TechnologyType::Language, ['ObjC', 'Obj-C']),
            new Technology('Go', TechnologyType::Language, ['Golang'], ambiguous: ['Go']),
            new Technology('PHP', TechnologyType::Language, ['PHP7', 'PHP8']),
            new Technology('SQL', TechnologyType::Language, ['T-SQL', 'PL/SQL']),
            new Technology('Swift', TechnologyType::Language, ['Swift 5'], ambiguous: ['Swift']),
            new Technology('SwiftUI', TechnologyType::Framework, ['Swift UI']),
            new Technology('Scala', TechnologyType::Language, ['Scala 3']),
            new Technology('Rust', TechnologyType::Language, ['Rustlang', 'RS'], ambiguous: ['Rust', 'RS']),
            new Technology('Lua', TechnologyType::Language, ['Luau'], ['Lua de Mel'], ['Lua']),
            new Technology('Visual Basic', TechnologyType::Language, ['VB', 'VB.NET', 'VB6']),
            new Technology('React', TechnologyType::Framework, ['React.js', 'ReactJS']),
            new Technology('React Native', TechnologyType::Framework, ['RN', 'ReactNative'], ambiguous: ['RN']),
            new Technology('Angular', TechnologyType::Framework, ['Angular 2+'], ['AngularJS', 'Angular.js']),
            new Technology('Vue', TechnologyType::Framework, ['Vue.js', 'VueJS', 'Vue 3']),
            new Technology('Next.js', TechnologyType::Framework, ['NextJS', 'Next'], ambiguous: ['Next']),
            new Technology('Node.js', TechnologyType::Framework, ['Node', 'NodeJS'], ambiguous: ['Node']),
            new Technology('Spring', TechnologyType::Framework, ['Spring Boot', 'Spring Framework'], ambiguous: ['Spring']),
            new Technology('Solid', TechnologyType::Framework, ['SolidJS', 'Solid.js'], ['SOLID']),
            new Technology('Express', TechnologyType::Framework, ['Express.js'], ambiguous: ['Express']),
            new Technology('jQuery', TechnologyType::Framework, ['JQuery', '$']),
            new Technology('Laravel', TechnologyType::Framework, ['Laravel PHP']),
            new Technology('Ruby on Rails', TechnologyType::Framework, ['Rails', 'RoR'], ambiguous: ['Rails']),
            new Technology('ASP.NET Core', TechnologyType::Framework, ['ASP.NET', '.NET Core', '.NET', 'dotnet']),
        ));
    }

    /** @return list<string> */
    private function extract(string $text, Confidence $minimum = Confidence::Low): array
    {
        return array_map(
            static fn(TechnologyMatch $match): string => $match->technology->name,
            $this->extractor->extract($text, $minimum),
        );
    }

    /** @return array<string, array{string, Confidence}> */
    private function extractWithConfidence(string $text, Confidence $minimum = Confidence::Low): array
    {
        $result = [];

        foreach ($this->extractor->extract($text, $minimum) as $match) {
            $result[$match->technology->name] = [$match->matchedText, $match->confidence];
        }

        return $result;
    }

    public function testTextWithoutTechnologiesReturnsEmptyList(): void
    {
        self::assertSame([], $this->extract(''));
        self::assertSame([], $this->extract('Vaga para analista com boa comunicação.'));
    }

    public function testReturnsCatalogInstances(): void
    {
        $php = new Technology('PHP', TechnologyType::Language);
        $extractor = new CatalogTechnologyExtractor(new TechnologyCatalog($php));

        $matches = $extractor->extract('Experiência com PHP');

        self::assertCount(1, $matches);
        self::assertSame($php, $matches[0]->technology);
        self::assertSame('PHP', $matches[0]->matchedText);
        self::assertSame(Confidence::High, $matches[0]->confidence);
    }

    public function testFindsByNameAndAlias(): void
    {
        self::assertSame(['PHP', 'Go'], $this->extract('Backend em PHP e Golang'));
    }

    public function testRemovesDuplicatesKeepingFirstOccurrenceOrder(): void
    {
        self::assertSame(
            ['Vue', 'PHP', 'Laravel'],
            $this->extract('Vue no front, PHP e Laravel no back. VueJS 3 e PHP 8.3 obrigatórios.'),
        );
    }

    #[DataProvider('caseVariations')]
    public function testIgnoresCaseForTermsWithThreeOrMoreCharacters(string $text, string $expected): void
    {
        self::assertSame([$expected], $this->extract($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function caseVariations(): iterable
    {
        yield 'lowercase' => ['conhecimento em python', 'Python'];
        yield 'uppercase' => ['JAVASCRIPT avançado', 'JavaScript'];
        yield 'mixed case alias' => ['GOLANG', 'Go'];
    }

    #[DataProvider('similarSpellings')]
    public function testRecognizesSimilarSpellingsOfSameTerm(string $text, string $expected): void
    {
        self::assertSame([$expected], $this->extract($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function similarSpellings(): iterable
    {
        yield 'attached version' => ['Vue3', 'Vue'];
        yield 'version with space' => ['Vue 2', 'Vue'];
        yield 'version with v prefix' => ['React v18', 'React'];
        yield 'version with dot' => ['Python3.12', 'Python'];
        yield 'version with space and dot' => ['PHP 8.3', 'PHP'];
        yield 'version with plus' => ['Java 17+', 'Java'];
        yield 'attached js suffix' => ['vuejs', 'Vue'];
        yield 'js suffix with dot' => ['Vue.JS', 'Vue'];
        yield 'js suffix with hyphen' => ['vue-js', 'Vue'];
        yield 'js suffix with space' => ['Node js', 'Node.js'];
        yield 'js suffix and version' => ['Next.js 14', 'Next.js'];
        yield 'optional separator in term' => ['Ruby on Rails', 'Ruby on Rails'];
        yield 'removed separator' => ['ASPNET', 'ASP.NET Core'];
        yield 'replaced separator' => ['React-Native', 'React Native'];
        yield 'two character separator' => ['VB .NET', 'Visual Basic'];
        yield 'space at case change' => ['Java Script', 'JavaScript'];
        yield 'hyphen at case change' => ['Type-Script', 'TypeScript'];
    }

    public function testPrefersLongestTerm(): void
    {
        self::assertSame(['JavaScript'], $this->extract('JavaScript'));
        self::assertSame(['React Native'], $this->extract('React Native'));
        self::assertSame(['SwiftUI'], $this->extract('SwiftUI'));
        self::assertSame(['Objective-C'], $this->extract('Objective-C'));
        self::assertSame(['ASP.NET Core'], $this->extract('ASP.NET Core'));
        self::assertSame(['SQL'], $this->extract('T-SQL e PL/SQL'));
    }

    public function testFindsSimilarTermsWhenTheyAppearSeparately(): void
    {
        self::assertSame(['Java', 'JavaScript'], $this->extract('Java, JavaScript'));
        self::assertSame(['React Native', 'React'], $this->extract('React Native e React'));
    }

    public function testDoesNotFindTermInsideAnotherWord(): void
    {
        self::assertSame([], $this->extract('Sistema escalável (scalable), reactive, rustic, Gopher, Pythonic'));
        self::assertSame([], $this->extract('Banco MySQL e curva ABC'));
    }

    public function testSingleLetterNamesAreCaseSensitive(): void
    {
        self::assertSame(['C', 'R'], $this->extract('Experiência com C e R'));
        self::assertSame([], $this->extract('vitamina c e letra r'));
    }

    public function testTermsUpToTwoCharactersAreCaseSensitive(): void
    {
        self::assertSame(['Go', 'JavaScript'], $this->extract('Go e JS'));
        self::assertSame([], $this->extract('let us go, i like js'));
    }

    public function testDistinguishesCFromCSharpAndCPlusPlus(): void
    {
        self::assertSame(['C#'], $this->extract('C#'));
        self::assertSame(['C++'], $this->extract('C++'));
        self::assertSame(['C', 'C++'], $this->extract('C/C++'));
        self::assertSame(['C', 'C++'], $this->extract('C / C++'));
        self::assertSame(['C#'], $this->extract('C Sharp'));
    }

    #[DataProvider('nonLanguageContexts')]
    public function testSingleLetterNamesIgnoreNonLanguageContexts(string $text): void
    {
        self::assertSame([], $this->extract($text));
    }

    /** @return iterable<string, array{string}> */
    public static function nonLanguageContexts(): iterable
    {
        yield 'C-level position' => ['Reporte ao C-level'];
        yield 'R&D' => ['Time de R&D'];
        yield 'R$ currency' => ['Salário de R$ 8.000'];
        yield 'apostrophe' => ["R's office"];
        yield 'abbreviation with dots' => ['Vale alimentação/V.R. no cartão'];
        yield 'R.E.D. abbreviation' => ['Métricas R.E.D. e observabilidade'];
        yield 'street abbreviation' => ['Endereço: R. Henrique Hoffmann, 110'];
        yield 'abbreviation of com' => ['Desenvolvedor Frontend C/ experiência'];
    }

    public function testDotRulesApplyOnlyToSingleLetterNames(): void
    {
        self::assertSame(['C#', 'C++'], $this->extract('Experiência em C#. Desejável C++.'));
        self::assertSame(['Rust'], $this->extract('Usamos Rust.'));
    }

    public function testDoesNotApplyVersionToSingleLetterNames(): void
    {
        self::assertSame([], $this->extract('Formulário C1 e R2'));
        self::assertSame(['C'], $this->extract('Padrão C99'));
    }

    public function testRespectsExclusions(): void
    {
        self::assertSame([], $this->extract('Legado em AngularJS e Angular.js'));
        self::assertSame(['Angular'], $this->extract('Migração de AngularJS para Angular 17'));
    }

    public function testExclusionDoesNotBlockLongerAlias(): void
    {
        self::assertSame([], $this->extract('Princípios SOLID e solid experience'));
        self::assertEquals(['Solid' => ['SolidJS', Confidence::High]], $this->extractWithConfidence('SolidJS'));
        self::assertSame(['Solid'], $this->extract('Solid.js'));
    }

    public function testExcludesPhrase(): void
    {
        self::assertSame([], $this->extract('Licença para aproveitar a Lua de Mel'));
        self::assertSame([], $this->extract('lua de mel'));
        self::assertEquals(['Lua' => ['Lua', Confidence::Medium]], $this->extractWithConfidence('Scripts em Lua'));
    }

    public function testIgnoresAliasesWithoutLetterOrDigit(): void
    {
        self::assertSame([], $this->extract('Bônus de $5000'));
    }

    public function testAcceptsTermsStartingWithDot(): void
    {
        self::assertSame(['ASP.NET Core'], $this->extract('Experiência em .NET'));
    }

    public function testLeadingDotOfTermIsLiteral(): void
    {
        self::assertSame([], $this->extract('Operadora (NET)'));
    }

    public function testSuffixesApplyToTermsWithoutExplicitAlias(): void
    {
        $svelte = new Technology('Svelte', TechnologyType::Framework);
        $extractor = new CatalogTechnologyExtractor(new TechnologyCatalog($svelte));

        self::assertSame('sveltejs 4', $extractor->extract('Front em sveltejs 4')[0]->matchedText);
        self::assertSame('Svelte.js', $extractor->extract('Svelte.js')[0]->matchedText);
    }

    public function testShortTermsDoNotUseSingleLetterBoundaries(): void
    {
        self::assertSame(['JavaScript', 'Go'], $this->extract('Experiência com JS. Serviços Go-based'));
    }

    public function testRecognizesTermAtStartAndEndWithPunctuation(): void
    {
        self::assertSame(['PHP', 'Python'], $this->extract('PHP, (Python).'));
    }

    public function testFailsWithInvalidUtf8Text(): void
    {
        $this->expectException(ExtractionFailed::class);

        (void) $this->extractor->extract("PHP \xff");
    }

    public function testWorksWithUnicodeText(): void
    {
        self::assertSame(['Python', 'Go'], $this->extract('Programação em Python → migração para Go!'));
    }

    public function testUnambiguousTermHasHighConfidence(): void
    {
        self::assertEquals(
            [
                'PHP' => ['php', Confidence::High],
                'Go' => ['Golang', Confidence::High],
                'Vue' => ['Vue3', Confidence::High],
            ],
            $this->extractWithConfidence('php, Golang e Vue3'),
        );
    }

    public function testAmbiguousTermWithCatalogSpellingHasMediumConfidence(): void
    {
        self::assertEquals(
            [
                'Spring' => ['Spring', Confidence::Medium],
                'Next.js' => ['Next', Confidence::Medium],
                'Go' => ['Go', Confidence::Medium],
                'Express' => ['Express', Confidence::Medium],
            ],
            $this->extractWithConfidence('Spring, Next, Go e Express'),
        );
    }

    #[DataProvider('ambiguousWithDifferentSpelling')]
    public function testAmbiguousTermWithDifferentSpellingHasLowConfidence(string $text, string $expected): void
    {
        self::assertEquals([$expected => [$text, Confidence::Low]], $this->extractWithConfidence($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function ambiguousWithDifferentSpelling(): iterable
    {
        yield 'lowercase' => ['next', 'Next.js'];
        yield 'uppercase' => ['SPRING', 'Spring'];
        yield 'common word' => ['express', 'Express'];
        yield 'rails' => ['rails', 'Ruby on Rails'];
    }

    #[DataProvider('ambiguousWithSuffix')]
    public function testAmbiguousTermWithSuffixHasHighConfidence(string $text, string $expected): void
    {
        self::assertEquals([$expected => [$text, Confidence::High]], $this->extractWithConfidence($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function ambiguousWithSuffix(): iterable
    {
        yield 'js suffix' => ['nextjs', 'Next.js'];
        yield 'js suffix with dot' => ['Node.js', 'Node.js'];
        yield 'version' => ['Next 14', 'Next.js'];
        yield 'attached version' => ['Swift5', 'Swift'];
        yield 'longer unambiguous alias' => ['spring boot', 'Spring'];
        yield 'alias with js suffix' => ['expressjs', 'Express'];
    }

    #[DataProvider('ambiguousAbbreviations')]
    public function testAmbiguousAliasUpToTwoCharactersHasLowConfidence(string $text, string $expected): void
    {
        self::assertEquals([$expected => [$text, Confidence::Low]], $this->extractWithConfidence($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function ambiguousAbbreviations(): iterable
    {
        yield 'RN state' => ['RN', 'React Native'];
        yield 'RS state' => ['RS', 'Rust'];
        yield 'CS' => ['CS', 'C#'];
        yield 'TS' => ['TS', 'TypeScript'];
    }

    public function testAmbiguousAbbreviationMatchesOnlyExactSpelling(): void
    {
        self::assertSame([], $this->extract('rn, rs, cs e ts'));
    }

    public function testShortAmbiguousCanonicalNameStaysMedium(): void
    {
        self::assertEquals(['Go' => ['Go', Confidence::Medium]], $this->extractWithConfidence('Go'));
    }

    public function testDuplicateKeepsHighestConfidenceAtFirstOccurrencePosition(): void
    {
        self::assertEquals(
            [
                'Next.js' => ['Next.js', Confidence::High],
                'PHP' => ['PHP', Confidence::High],
            ],
            $this->extractWithConfidence('Next steps: PHP e Next.js'),
        );
        self::assertSame(['Next.js', 'PHP'], $this->extract('next steps: PHP e Next.js'));
    }

    public function testDuplicateKeepsFirstTextWhenConfidenceIsEqual(): void
    {
        self::assertEquals(['Go' => ['Golang', Confidence::High]], $this->extractWithConfidence('Golang e golang'));
    }

    public function testFiltersByMinimumConfidence(): void
    {
        $text = 'Experiência com Spring, PHP, express e next. Vaga em Porto Alegre/RS';

        self::assertSame(['Spring', 'PHP', 'Express', 'Next.js', 'Rust'], $this->extract($text));
        self::assertSame(['Spring', 'PHP'], $this->extract($text, Confidence::Medium));
        self::assertSame(['PHP'], $this->extract($text, Confidence::High));
    }

    public function testDefaultMinimumConfidenceIsLow(): void
    {
        self::assertCount(1, $this->extractor->extract('next'));
    }
}
