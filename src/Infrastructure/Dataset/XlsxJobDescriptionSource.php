<?php

declare(strict_types = 1);

namespace JobFilter\Infrastructure\Dataset;

use JobFilter\Application\Ranking\JobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionsUnavailable;

final readonly class XlsxJobDescriptionSource implements JobDescriptionSource
{
    private const string WORKSHEET = 'xl/worksheets/sheet1.xml';

    private const string SHARED_STRINGS = 'xl/sharedStrings.xml';

    private const array DEFAULT_COLUMNS = ['Job_description', 'Job_intro'];

    /**
     * @param list<string> $columns
     */
    public function __construct(
        private string $path,
        private array $columns = self::DEFAULT_COLUMNS,
    ) {}

    #[\Override]
    public function descriptions(): iterable
    {
        [$worksheet, $sharedStrings] = $this->entries();
        $strings = $sharedStrings === null ? [] : $this->sharedStrings($sharedStrings);
        $columnLetter = null;

        foreach ($worksheet->sheetData->row as $row) {
            $cells = $this->cells($row, $strings);

            if ($columnLetter === null) {
                $columnLetter = $this->columnLetter($cells);

                continue;
            }

            $value = trim($cells[$columnLetter] ?? '');

            if ($value !== '') {
                yield $value;
            }
        }
    }

    /**
     * @param array<string, string> $header
     */
    private function columnLetter(array $header): string
    {
        foreach ($this->columns as $column) {
            $letter = array_search($column, $header, true);

            if ($letter !== false) {
                return $letter;
            }
        }

        throw JobDescriptionsUnavailable::missingColumns($this->path, $this->columns);
    }

    /**
     * @return array{\SimpleXMLElement, ?\SimpleXMLElement}
     */
    private function entries(): array
    {
        $zip = new \ZipArchive();

        if (!is_file($this->path) || $zip->open($this->path, \ZipArchive::RDONLY) !== true) {
            throw JobDescriptionsUnavailable::unreadable($this->path);
        }

        $worksheet = $zip->getFromName(self::WORKSHEET);
        $sharedStrings = $zip->getFromName(self::SHARED_STRINGS);
        $zip->close();

        if ($worksheet === false) {
            throw JobDescriptionsUnavailable::missingWorksheet($this->path);
        }

        return [$this->xml($worksheet), $sharedStrings === false ? null : $this->xml($sharedStrings)];
    }

    private function xml(string $contents): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($contents, options: LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml === false ? throw JobDescriptionsUnavailable::unreadable($this->path) : $xml;
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(\SimpleXMLElement $sharedStrings): array
    {
        $strings = [];

        foreach ($sharedStrings->si as $item) {
            $strings[] = $this->text($item);
        }

        return $strings;
    }

    /**
     * @param list<string> $strings
     *
     * @return array<string, string>
     */
    private function cells(\SimpleXMLElement $row, array $strings): array
    {
        $cells = [];

        foreach ($row->c as $cell) {
            $letter = preg_replace('/\d+/', '', (string) $cell['r']) ?? '';
            $cells[$letter] = match ((string) $cell['t']) {
                's' => $strings[(int) $cell->v] ?? '',
                'inlineStr' => $this->text($cell->is),
                default => (string) $cell->v,
            };
        }

        return $cells;
    }

    private function text(\SimpleXMLElement $item): string
    {
        $text = (string) $item->t;

        foreach ($item->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }
}
