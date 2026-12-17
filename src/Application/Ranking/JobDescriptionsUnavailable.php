<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

final class JobDescriptionsUnavailable extends \RuntimeException
{
    public static function unreadable(string $path): self
    {
        return new self(sprintf('Unable to read the dataset "%s".', $path));
    }

    public static function missingWorksheet(string $path): self
    {
        return new self(sprintf('The dataset "%s" has no worksheet.', $path));
    }

    /**
     * @param list<string> $columns
     */
    public static function missingColumns(string $path, array $columns): self
    {
        return new self(sprintf(
            'The dataset "%s" has none of the columns: %s.',
            $path,
            implode(', ', array_map(static fn(string $column): string => '"' . $column . '"', $columns)),
        ));
    }

    public static function noWorkbooks(string $directory): self
    {
        return new self(sprintf('The directory "%s" has no .xlsx datasets.', $directory));
    }
}
