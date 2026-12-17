<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final class InvalidTechnology extends \DomainException
{
    public static function emptyName(): self
    {
        return new self('The technology name must contain at least one letter or digit.');
    }

    public static function emptyAlias(string $technology): self
    {
        return new self(sprintf('The technology "%s" has an empty alias.', $technology));
    }

    public static function emptyExclusion(string $technology): self
    {
        return new self(sprintf('The technology "%s" has an empty exclusion.', $technology));
    }

    public static function unknownAmbiguousTerm(string $technology, string $term): self
    {
        return new self(sprintf(
            'The ambiguous term "%s" is neither the name nor an alias of the technology "%s".',
            $term,
            $technology,
        ));
    }
}
