<?php

declare(strict_types = 1);

namespace Tests\Support;

final class Workbook
{
    private const string NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @param list<list<string|null>> $rows
     */
    public static function create(string $path, array $rows, bool $inlineStrings = false): void
    {
        $strings = [];
        $sheetRows = '';

        foreach ($rows as $rowIndex => $row) {
            $cells = '';

            foreach ($row as $columnIndex => $value) {
                if ($value === null) {
                    continue;
                }

                $reference = 'ABCDEFGHIJ'[$columnIndex] . ($rowIndex + 1);
                $escaped = htmlspecialchars($value, ENT_XML1);

                if ($inlineStrings) {
                    $cells .= sprintf('<c r="%s" t="inlineStr"><is><t>%s</t></is></c>', $reference, $escaped);
                } else {
                    $strings[] = '<si><t>' . $escaped . '</t></si>';
                    $cells .= sprintf('<c r="%s" t="s"><v>%d</v></c>', $reference, count($strings) - 1);
                }
            }

            $sheetRows .= sprintf('<row r="%d">%s</row>', $rowIndex + 1, $cells);
        }

        self::raw($path, $sheetRows, $inlineStrings ? null : implode('', $strings));
    }

    public static function raw(string $path, string $rows, ?string $sharedStrings): void
    {
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            '<worksheet xmlns="' . self::NAMESPACE . '"><sheetData>' . $rows . '</sheetData></worksheet>',
        );

        if ($sharedStrings !== null) {
            $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="' . self::NAMESPACE . '">' . $sharedStrings . '</sst>');
        }

        $zip->close();
    }
}
