<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

final class InvalidRankingLimit extends \InvalidArgumentException
{
    public static function belowOne(int $limit): self
    {
        return new self(sprintf('The ranking limit must be at least 1, %d given.', $limit));
    }
}
