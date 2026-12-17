<?php

declare(strict_types = 1);

namespace JobFilter\Domain\Technology;

final readonly class CatalogTechnologyExtractor implements TechnologyExtractor
{
    private const string SEPARATOR = '[\s.\-_]{0,2}';

    private const string CASE_SEPARATOR = '[\s.\-_]?';

    private const string JS_SUFFIX = '(?:[\s.\-_]?js)?';

    private const string VERSION_SUFFIX = '(?:[\s\-_]?v?\d+(?:\.\d+)*(?:\.x)?\+?)?';

    private const string BEFORE = '(?<![\p{L}\p{N}_])';

    private const string AFTER = '(?![\p{L}\p{N}_+#])';

    private const string LETTER_BEFORE = '(?<![\p{L}\p{N}_\-&\'’$.])';

    private const string LETTER_AFTER = '(?![\p{L}\p{N}_+#\-&\'’$.]|\/\s)';

    private const string EXCLUSION = 'x';

    private const int SHORT_TERM_MAX_LENGTH = 2;

    private string $regex;

    /** @var list<array{Technology, string}> */
    private array $terms;

    public function __construct(TechnologyCatalog $catalog)
    {
        $terms = [];
        $alternatives = [];

        foreach ($catalog->technologies as $technology) {
            foreach ($technology->excludes as $exclusion) {
                $alternatives[] = $this->alternative($exclusion, self::EXCLUSION, exclusion: true);
            }

            foreach ($technology->terms() as $term) {
                $alternatives[] = $this->alternative($term, (string) count($terms), exclusion: false);
                $terms[] = [$technology, $term];
            }
        }

        usort($alternatives, static fn(array $a, array $b): int => $b['priority'] <=> $a['priority']);

        $long = $this->join(array_filter($alternatives, static fn(array $a): bool => $a['kind'] === 'long'));
        $short = $this->join(array_filter($alternatives, static fn(array $a): bool => $a['kind'] === 'short'));
        $letters = $this->join(array_filter($alternatives, static fn(array $a): bool => $a['kind'] === 'letter'));

        $words = '(?i:(?:' . $long . ')' . self::JS_SUFFIX . self::VERSION_SUFFIX . ')'
            . ($short === '' ? '' : '|' . $short);

        $this->terms = $terms;
        $this->regex = '/' . self::BEFORE . '(?:' . $words . ')' . self::AFTER
            . ($letters === '' ? '' : '|' . self::LETTER_BEFORE . '(?:' . $letters . ')' . self::LETTER_AFTER)
            . '/u';
    }

    /**
     * @return list<TechnologyMatch>
     *
     * @throws ExtractionFailed
     */
    #[\Override]
    #[\NoDiscard]
    public function extract(string $text, Confidence $minimum = Confidence::Low): array
    {
        if (preg_match_all($this->regex, $text, $occurrences, PREG_SET_ORDER) === false) {
            throw ExtractionFailed::because(preg_last_error_msg());
        }

        /** @var array<string, TechnologyMatch> $found */
        $found = [];

        foreach ($occurrences as $occurrence) {
            $mark = $occurrence['MARK'] ?? self::EXCLUSION;

            if ($mark === self::EXCLUSION) {
                continue;
            }

            [$technology, $term] = $this->terms[(int) $mark];
            $candidate = new TechnologyMatch($technology, $this->confidence($technology, $term, $occurrence[0]), $occurrence[0]);
            $current = $found[$technology->name] ?? null;

            if ($current === null || !$current->confidence->isAtLeast($candidate->confidence)) {
                $found[$technology->name] = $candidate;
            }
        }

        return $found
            |> (static fn(array $matches): array => array_filter(
                $matches,
                static fn(TechnologyMatch $match): bool => $match->confidence->isAtLeast($minimum),
            ))
            |> array_values(...);
    }

    private function confidence(Technology $technology, string $term, string $matched): Confidence
    {
        if (!$technology->isAmbiguous($term)) {
            return Confidence::High;
        }

        if ($this->isShortAlias($technology, $term)) {
            return Confidence::Low;
        }

        if ($this->hasSuffix($matched, $term)) {
            return Confidence::High;
        }

        return $matched === $term ? Confidence::Medium : Confidence::Low;
    }

    private function isShortAlias(Technology $technology, string $term): bool
    {
        return $term !== $technology->name && $this->alphanumericLength($term) <= self::SHORT_TERM_MAX_LENGTH;
    }

    private function hasSuffix(string $matched, string $term): bool
    {
        return mb_strtolower($matched) !== mb_strtolower($term);
    }

    /**
     * @param array<array{pattern: string, kind: string, priority: array{int, int, int}}> $alternatives
     */
    private function join(array $alternatives): string
    {
        return implode('|', array_column($alternatives, 'pattern'));
    }

    /**
     * @return array{pattern: string, kind: 'long'|'short'|'letter', priority: array{int, int, int}}
     */
    private function alternative(string $term, string $mark, bool $exclusion): array
    {
        $length = $this->alphanumericLength($term);

        return [
            'pattern' => $this->body($term) . '(*MARK:' . $mark . ')',
            'kind' => match (true) {
                $length > self::SHORT_TERM_MAX_LENGTH => 'long',
                preg_match('/^\p{L}$/u', $term) === 1 => 'letter',
                default => 'short',
            },
            'priority' => [$length, mb_strlen($term), $exclusion ? 1 : 0],
        ];
    }

    private function body(string $term): string
    {
        $body = '';
        $previous = '';

        foreach (mb_str_split($term) as $char) {
            if (preg_match('/[\s.\-_]/u', $char) === 1) {
                $body .= match (true) {
                    $body === '' => preg_quote($char, '/'),
                    str_ends_with($body, self::SEPARATOR) => '',
                    default => self::SEPARATOR,
                };
            } else {
                if (preg_match('/\p{Ll}/u', $previous) === 1 && preg_match('/\p{Lu}/u', $char) === 1) {
                    $body .= self::CASE_SEPARATOR;
                }

                $body .= preg_quote($char, '/');
            }

            $previous = $char;
        }

        return $body;
    }

    private function alphanumericLength(string $term): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}]/u', $term);
    }
}
