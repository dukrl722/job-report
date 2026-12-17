<?php

declare(strict_types = 1);

namespace Tests\Unit\Domain\Technology;

use JobFilter\Domain\Technology\Confidence;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Confidence::class)]
final class ConfidenceTest extends TestCase
{
    #[DataProvider('comparisons')]
    public function testComparesLevels(Confidence $confidence, Confidence $minimum, bool $expected): void
    {
        self::assertSame($expected, $confidence->isAtLeast($minimum));
    }

    /** @return iterable<string, array{Confidence, Confidence, bool}> */
    public static function comparisons(): iterable
    {
        yield 'high >= high' => [Confidence::High, Confidence::High, true];
        yield 'high >= medium' => [Confidence::High, Confidence::Medium, true];
        yield 'high >= low' => [Confidence::High, Confidence::Low, true];
        yield 'medium < high' => [Confidence::Medium, Confidence::High, false];
        yield 'medium >= medium' => [Confidence::Medium, Confidence::Medium, true];
        yield 'medium >= low' => [Confidence::Medium, Confidence::Low, true];
        yield 'low < high' => [Confidence::Low, Confidence::High, false];
        yield 'low < medium' => [Confidence::Low, Confidence::Medium, false];
        yield 'low >= low' => [Confidence::Low, Confidence::Low, true];
    }

    public function testSerializableValues(): void
    {
        self::assertSame(['high', 'medium', 'low'], array_column(Confidence::cases(), 'value'));
    }
}
