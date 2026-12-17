<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final class ExtractionFailed extends \DomainException
{
    public static function because(string $reason): self
    {
        return new self(sprintf('Unable to analyze the text: %s.', $reason));
    }
}
