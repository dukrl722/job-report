<?php

declare(strict_types = 1);

namespace Tests\Feature\Infrastructure\Dataset;

use JobFilter\Application\Ranking\JobDescriptionsUnavailable;
use JobFilter\Infrastructure\Dataset\XlsxJobDescriptionSource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\Support\Workbook;

#[CoversClass(XlsxJobDescriptionSource::class)]
#[CoversClass(JobDescriptionsUnavailable::class)]
final class XlsxJobDescriptionSourceTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryFiles = [];

    #[\Override]
    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaryFiles);
    }

    private function temporaryPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dataset');
        self::assertIsString($path);
        $this->temporaryFiles[] = $path;

        return $path;
    }

    /**
     * @param list<list<string|null>> $rows
     */
    private function workbook(array $rows, bool $inlineStrings = false): string
    {
        $path = $this->temporaryPath();
        Workbook::create($path, $rows, $inlineStrings);

        return $path;
    }

    /**
     * @param list<string>|null $columns
     *
     * @return list<string>
     */
    private function read(string $path, ?array $columns = null): array
    {
        $source = $columns === null
            ? new XlsxJobDescriptionSource($path)
            : new XlsxJobDescriptionSource($path, $columns);

        return iterator_to_array($source->descriptions(), false);
    }

    public function testReadsJobDescriptionColumnWithSharedStrings(): void
    {
        $path = $this->workbook([
            ['Company', 'Job_title', 'Job_description'],
            ['Acme', 'Dev PHP', 'Vaga para PHP & Laravel'],
            ['Beta', 'Dev Go', 'Golang developer'],
        ]);

        self::assertSame(['Vaga para PHP & Laravel', 'Golang developer'], $this->read($path));
    }

    public function testDetectsJobIntroColumnWhenJobDescriptionIsMissing(): void
    {
        $path = $this->workbook([
            ['Title', 'Company', 'Job_intro'],
            ['Dev Front', 'Acme', 'React e TypeScript'],
        ]);

        self::assertSame(['React e TypeScript'], $this->read($path));
    }

    public function testPrefersJobDescriptionOverJobIntro(): void
    {
        $path = $this->workbook([
            ['Job_intro', 'Job_description'],
            ['Resumo da vaga', 'Descrição completa com PHP'],
        ]);

        self::assertSame(['Descrição completa com PHP'], $this->read($path));
    }

    public function testReadsCustomColumnsInPriorityOrder(): void
    {
        $path = $this->workbook([['Job_title', 'Job_description'], ['Dev PHP', 'Laravel']]);

        self::assertSame(['Dev PHP'], $this->read($path, ['Summary', 'Job_title']));
    }

    public function testReadsInlineStrings(): void
    {
        $path = $this->workbook([['Job_description'], ['React e Node.js']], inlineStrings: true);

        self::assertSame(['React e Node.js'], $this->read($path));
    }

    public function testReadsRichTextRuns(): void
    {
        $path = $this->temporaryPath();
        Workbook::raw(
            $path,
            '<row r="1"><c r="A1" t="s"><v>0</v></c></row><row r="2"><c r="A2" t="s"><v>1</v></c></row>',
            '<si><t>Job_description</t></si><si><r><t>React </t></r><r><t>e Vue</t></r></si>',
        );

        self::assertSame(['React e Vue'], $this->read($path));
    }

    public function testSkipsEmptyAndMissingCellsAndTrimsValues(): void
    {
        $path = $this->workbook([
            ['Company', 'Job_description'],
            ['Acme', '  Python  '],
            ['Beta', '   '],
            ['Gamma', null],
            [null, 'Java'],
        ]);

        self::assertSame(['Python', 'Java'], $this->read($path));
    }

    public function testFailsWhenFileDoesNotExist(): void
    {
        $this->expectException(JobDescriptionsUnavailable::class);
        $this->expectExceptionMessage('missing.xlsx');

        $this->read('/tmp/missing.xlsx');
    }

    public function testFailsWhenFileIsNotAWorkbook(): void
    {
        $path = $this->temporaryPath();
        file_put_contents($path, 'not a zip file');

        $this->expectException(JobDescriptionsUnavailable::class);

        $this->read($path);
    }

    public function testFailsWhenWorksheetIsMissing(): void
    {
        $path = $this->temporaryPath();
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook/>');
        $zip->close();

        $this->expectException(JobDescriptionsUnavailable::class);

        $this->read($path);
    }

    public function testFailsWhenWorksheetIsNotValidXml(): void
    {
        $path = $this->temporaryPath();
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet><sheetData>');
        $zip->close();

        $this->expectException(JobDescriptionsUnavailable::class);

        $this->read($path);
    }

    public function testFailsWhenNoCandidateColumnExists(): void
    {
        $path = $this->workbook([['Company', 'Job_title'], ['Acme', 'Dev PHP']]);

        $this->expectException(JobDescriptionsUnavailable::class);
        $this->expectExceptionMessage('"Job_description", "Job_intro"');

        $this->read($path);
    }
}
