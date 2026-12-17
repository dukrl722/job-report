<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

enum TechnologyType: string
{
    case Language = 'language';
    case Framework = 'framework';
}
