<?php

namespace BlackpigCreatif\Truchement\Query;

use BlackpigCreatif\Truchement\Locales;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;

final class LocalisedQuery
{
    public static function whereLike(Builder $query, string $column, string $term, ?string $locale = null, ?bool $fallback = null, string $boolean = 'and'): Builder
    {
        [$expression, $bindings] = self::expression($query, $column, $locale, $fallback);

        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';

        return $query->whereRaw("{$expression} like ? escape '!'", [...$bindings, $pattern], $boolean);
    }

    public static function orderBy(Builder $query, string $column, string $direction = 'asc', ?string $locale = null, ?bool $fallback = null): Builder
    {
        $direction = strtolower($direction);

        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException("Sort direction must be asc or desc, [{$direction}] given.");
        }

        [$expression, $bindings] = self::expression($query, $column, $locale, $fallback);

        return $query->orderByRaw("{$expression} {$direction}", $bindings);
    }

    /**
     * The value the table shows: the locale, falling back to the default locale when it is missing.
     * MySQL extracts JSON as utf8mb4_bin, so the collation is what makes matching and sorting
     * case- and accent-insensitive.
     *
     * @return array{0: string, 1: list<string>}
     */
    public static function expression(Builder $query, string $column, ?string $locale = null, ?bool $fallback = null): array
    {
        $locale = self::guardLocale($locale ?? Locales::current());
        $fallback ??= (bool) config('truchement.fallback', true);
        $wrapped = $query->getGrammar()->wrap($column);
        $connection = $query->getConnection();

        [$extract, $suffix] = match ($connection instanceof Connection ? $connection->getDriverName() : null) {
            'mysql', 'mariadb' => ["json_unquote(json_extract({$wrapped}, ?))", ' collate ' . self::collation()],
            'sqlite' => ["json_extract({$wrapped}, ?)", ''],
            default => throw new InvalidArgumentException('Truchement query helpers support MySQL, MariaDB and SQLite only.'),
        };

        $default = Locales::default();

        if (! $fallback || $locale === $default) {
            return ["{$extract}{$suffix}", [self::path($locale)]];
        }

        return ["coalesce({$extract}, {$extract}){$suffix}", [self::path($locale), self::path($default)]];
    }

    private static function path(string $locale): string
    {
        return "$.\"{$locale}\"";
    }

    private static function guardLocale(string $locale): string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $locale) !== 1) {
            throw new InvalidArgumentException("Invalid locale code [{$locale}].");
        }

        return $locale;
    }

    private static function collation(): string
    {
        $collation = config('truchement.collation', 'utf8mb4_unicode_ci');

        if (preg_match('/^[A-Za-z0-9_]+$/', $collation) !== 1) {
            throw new InvalidArgumentException("Invalid collation [{$collation}].");
        }

        return $collation;
    }
}
