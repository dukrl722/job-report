<?php

declare(strict_types = 1);

namespace Tests\Feature\Infrastructure\Dataset;

use JobFilter\Application\Ranking\CompositeJobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionsUnavailable;
use JobFilter\Infrastructure\Dataset\XlsxJobDescriptionSource;
use JobFilter\Infrastructure\Dataset\XlsxJobDescriptionSourceFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\Support\Workbook;

#[CoversClass(XlsxJobDescriptionSourceFactory::class)]
#[CoversClass(XlsxJobDescriptionSource::class)]
#[CoversClass(CompositeJobDescriptionSource::class)]
#[CoversClass(JobDescriptionsUnavailable::class)]
final class XlsxJobDescriptionSourceFactoryTest extends TestCase
{
    private string $directory;

    #[\Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/datasets-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    #[\Override]
    protected function tearDown(): void
    {
        $files = glob($this->directory . '/*');
        array_map(unlink(...), $files === false ? [] : $files);
        rmdir($this->directory);
    }

    /**
     * @return list<string>
     */
    private function read(string $path): array
    {
        return iterator_to_array(new XlsxJobDescriptionSourceFactory()->fromPath($path)->descriptions(), false);
    }

    public function testReadsSingleFile(): void
    {
        Workbook::create($this->directory . '/glassdoor.xlsx', [['Job_description'], ['PHP e Laravel']]);

        self::assertSame(['PHP e Laravel'], $this->read($this->directory . '/glassdoor.xlsx'));
    }

    public function testReadsEveryWorkbookInDirectoryInAlphabeticalOrder(): void
    {
        Workbook::create($this->directory . '/b_linkedin.xlsx', [['Job_intro'], ['Vaga B']]);
        Workbook::create($this->directory . '/a_glassdoor.xlsx', [['Job_description'], ['Vaga A']]);
        file_put_contents($this->directory . '/notes.txt', 'ignored');

        self::assertSame(['Vaga A', 'Vaga B'], $this->read($this->directory));
    }

    public function testFailsWhenDirectoryHasNoWorkbooks(): void
    {
        file_put_contents($this->directory . '/notes.txt', 'ignored');

        $this->expectException(JobDescriptionsUnavailable::class);
        $this->expectExceptionMessage($this->directory);

        $this->read($this->directory);
    }
}
