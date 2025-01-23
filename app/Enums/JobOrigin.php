<?php

declare(strict_types=1);

namespace App\Enums;

enum JobOrigin: string
{
    case LINKEDIN = 'linkedin';
    case GLASSDOOR = 'glassdoor';

    public static function toArray(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::LINKEDIN => __('LinkedIn'),
            self::GLASSDOOR => __('Glassdoor'),
        };
    }
}
