<?php

declare(strict_types = 1);

namespace JobFilter\Interface\Cli;

final readonly class CommandResult
{
    private function __construct(
        public int $exitCode,
        public string $output,
        public string $errors,
    ) {}

    public static function success(string $output): self
    {
        return new self(0, $output, '');
    }

    public static function failure(string $message): self
    {
        return new self(1, '', $message . "\n");
    }
}
