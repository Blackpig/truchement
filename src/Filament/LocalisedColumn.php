<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Localised;
use BlackpigCreatif\Truchement\Query\LocalisedQuery;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

final class LocalisedColumn
{
    // searchable() and sortable() replace the query closures set here, so they are flags on
    // ->localised() rather than calls chained after it.
    public static function configure(TextColumn $column, bool $searchable = false, bool $sortable = false): TextColumn
    {
        $name = $column->getName();

        if (str_contains($name, '.')) {
            throw new InvalidArgumentException("->localised() does not support relationship columns yet [{$name}].");
        }

        $column->formatStateUsing(fn (mixed $state): mixed => $state instanceof Localised ? $state->in() : $state);

        if ($searchable) {
            $column->searchable(query: function (Builder $query, string $search) use ($name): Builder {
                LocalisedQuery::whereLike($query->getQuery(), $query->qualifyColumn($name), $search);

                return $query;
            });
        }

        if ($sortable) {
            $column->sortable(query: function (Builder $query, string $direction) use ($name): Builder {
                LocalisedQuery::orderBy($query->getQuery(), $query->qualifyColumn($name), $direction);

                return $query;
            });
        }

        return $column;
    }
}
