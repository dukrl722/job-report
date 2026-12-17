<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final class InvalidCatalog extends \DomainException
{
    public static function empty(): self
    {
        return new self('The catalog must contain at least one technology.');
    }

    public static function duplicatedTerm(string $term, string $technology, string $owner): self
    {
        return new self(sprintf(
            'The term "%s" of the technology "%s" already belongs to the technology "%s".',
            $term,
            $technology,
            $owner,
        ));
    }
}
