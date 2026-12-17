<?php

declare(strict_types = 1);

namespace JobFilter\Infrastructure\Technology;

use JobFilter\Domain\Technology\InvalidCatalog;
use JobFilter\Domain\Technology\InvalidTechnology;
use JobFilter\Domain\Technology\Technology;
use JobFilter\Domain\Technology\TechnologyCatalog;
use JobFilter\Domain\Technology\TechnologyType;

final class JsonTechnologyCatalogLoader
{
    #[\NoDiscard]
    public function load(string $path): TechnologyCatalog
    {
        $contents = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw CatalogLoadFailed::unreadable($path);
        }

        try {
            $items = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw CatalogLoadFailed::invalidJson($path, $exception);
        }

        if (!is_array($items) || !array_is_list($items)) {
            throw CatalogLoadFailed::invalidFormat($path, 'the root must be a list');
        }

        try {
            return new TechnologyCatalog(...array_map(
                fn(mixed $item, int $index): Technology => $this->technology($path, $index, $item),
                $items,
                array_keys($items),
            ));
        } catch (InvalidTechnology|InvalidCatalog $exception) {
            throw CatalogLoadFailed::invalidFormat($path, $exception->getMessage(), $exception);
        }
    }

    /**
     * @param mixed $item JSON item not yet validated
     */
    private function technology(string $path, int $index, mixed $item): Technology
    {
        if (!is_array($item) || !isset($item['name']) || !is_string($item['name'])) {
            throw CatalogLoadFailed::invalidFormat($path, sprintf('item %d requires a string "name"', $index));
        }

        $type = isset($item['type']) && is_string($item['type']) ? TechnologyType::tryFrom($item['type']) : null;

        if ($type === null) {
            throw CatalogLoadFailed::invalidFormat($path, sprintf(
                'item %d requires a "type" of: %s',
                $index,
                implode(', ', array_column(TechnologyType::cases(), 'value')),
            ));
        }

        return new Technology(
            $item['name'],
            $type,
            $this->strings($path, $index, $item, 'variants'),
            $this->strings($path, $index, $item, 'excludes'),
            $this->strings($path, $index, $item, 'ambiguous'),
        );
    }

    /**
     * @param array<mixed> $item
     *
     * @return list<string>
     */
    private function strings(string $path, int $index, array $item, string $field): array
    {
        $values = $item[$field] ?? [];

        if (!is_array($values) || !array_is_list($values)) {
            throw CatalogLoadFailed::invalidFormat($path, sprintf('"%s" of item %d must be a list', $field, $index));
        }

        return array_map(
            static fn(mixed $value): string => is_string($value)
                ? $value
                : throw CatalogLoadFailed::invalidFormat($path, sprintf('"%s" of item %d must contain only strings', $field, $index)),
            $values,
        );
    }
}
