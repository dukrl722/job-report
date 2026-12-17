<?php

declare(strict_types = 1);

namespace Tests\Unit\Domain\Technology;

use JobFilter\Domain\Technology\TechnologyType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TechnologyType::class)]
final class TechnologyTypeTest extends TestCase
{
    public function testSerializableValues(): void
    {
        self::assertSame(['language', 'framework'], array_column(TechnologyType::cases(), 'value'));
    }
}
