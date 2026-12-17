<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final readonly class TechnologyCatalog
{
    /** @var list<Technology> */
    public array $technologies;

    public function __construct(Technology ...$technologies)
    {
        $this->technologies = array_values($technologies);

        if ($this->technologies === []) {
            throw InvalidCatalog::empty();
        }

        $owners = [];

        foreach ($this->technologies as $technology) {
            foreach ($technology->terms() as $term) {
                $key = mb_strtolower($term);

                if (isset($owners[$key])) {
                    throw InvalidCatalog::duplicatedTerm($term, $technology->name, $owners[$key]);
                }

                $owners[$key] = $technology->name;
            }
        }
    }
}
