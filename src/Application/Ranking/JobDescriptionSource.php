<?php

declare(strict_types = 1);

namespace JobFilter\Application\Ranking;

interface JobDescriptionSource
{
    /**
     * @return iterable<string>
     *
     * @throws JobDescriptionsUnavailable
     */
    public function descriptions(): iterable;
}
