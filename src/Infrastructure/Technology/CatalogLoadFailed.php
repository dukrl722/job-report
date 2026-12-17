<?php

declare(strict_types = 1);

namespace JobFilter\Infrastructure\Technology;

final class CatalogLoadFailed extends \RuntimeException
{
    public static function unreadable(string $path): self
    {
        return new self(sprintf('Unable to read the technology catalog "%s".', $path));
    }

    public static function invalidJson(string $path, \JsonException $previous): self
    {
        return new self(sprintf('The catalog "%s" is not valid JSON: %s', $path, $previous->getMessage()), previous: $previous);
    }

    public static function invalidFormat(string $path, string $reason, ?\Throwable $previous = null): self
    {
        return new self(sprintf('The catalog "%s" has an invalid format: %s', $path, $reason), previous: $previous);
    }
}
