<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final readonly class Technology
{
    public string $name;

    /** @var list<string> */
    public array $aliases;

    /** @var list<string> */
    public array $excludes;

    /** @var list<string> */
    public array $ambiguous;

    /** @var list<string> */
    private array $terms;

    /**
     * @param list<string> $aliases
     * @param list<string> $excludes
     * @param list<string> $ambiguous
     */
    public function __construct(
        string $name,
        public TechnologyType $type,
        array $aliases = [],
        array $excludes = [],
        array $ambiguous = [],
    ) {
        $this->name = trim($name);

        if (!$this->hasAlphanumeric($this->name)) {
            throw InvalidTechnology::emptyName();
        }

        $this->aliases = array_map(
            fn(string $alias): string => $this->filled($alias) ?? throw InvalidTechnology::emptyAlias($this->name),
            $aliases,
        );
        $this->excludes = array_map(
            fn(string $exclusion): string => $this->filled($exclusion) ?? throw InvalidTechnology::emptyExclusion($this->name),
            $excludes,
        );
        $this->ambiguous = array_map(trim(...), $ambiguous);

        foreach ($this->ambiguous as $term) {
            if ($term !== $this->name && !in_array($term, $this->aliases, true)) {
                throw InvalidTechnology::unknownAmbiguousTerm($this->name, $term);
            }
        }

        $this->terms = $this->distinctTerms([$this->name, ...$this->aliases]);
    }

    /**
     * @return list<string>
     */
    #[\NoDiscard]
    public function terms(): array
    {
        return $this->terms;
    }

    #[\NoDiscard]
    public function isAmbiguous(string $term): bool
    {
        return in_array($term, $this->ambiguous, true);
    }

    private function filled(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function hasAlphanumeric(string $value): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', $value) === 1;
    }

    /**
     * @param list<string> $candidates
     *
     * @return list<string>
     */
    private function distinctTerms(array $candidates): array
    {
        $terms = [];

        foreach ($candidates as $candidate) {
            $key = mb_strtolower($candidate);

            if ($this->hasAlphanumeric($candidate) && !isset($terms[$key])) {
                $terms[$key] = $candidate;
            }
        }

        return array_values($terms);
    }
}
