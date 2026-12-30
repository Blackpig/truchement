<?php

namespace BlackpigCreatif\Truchement;

use BlackpigCreatif\Truchement\Filament\LocalisedColumn;
use BlackpigCreatif\Truchement\Filament\LocalisedField;
use BlackpigCreatif\Truchement\Query\LocalisedQuery;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Blade;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class TruchementServiceProvider extends PackageServiceProvider
{
    public static string $name = 'truchement';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(Locales::class);
    }

    public function packageBooted(): void
    {
        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'truchement');

        $this->registerQueryMacros();
        $this->registerFilamentMacros();
    }

    private function registerQueryMacros(): void
    {
        Builder::macro('whereLocalisedLike', fn (string $column, string $term, ?string $locale = null, ?bool $fallback = null): Builder => LocalisedQuery::whereLike($this, $column, $term, $locale, $fallback));
        Builder::macro('orWhereLocalisedLike', fn (string $column, string $term, ?string $locale = null, ?bool $fallback = null): Builder => LocalisedQuery::whereLike($this, $column, $term, $locale, $fallback, 'or'));
        Builder::macro('orderByLocalised', fn (string $column, string $direction = 'asc', ?string $locale = null, ?bool $fallback = null): Builder => LocalisedQuery::orderBy($this, $column, $direction, $locale, $fallback));
    }

    private function registerFilamentMacros(): void
    {
        self::fieldMacro('localised', fn (string | array | false $required = 'default', array $except = []): Component => LocalisedField::wrap($this, $required, $except));
        self::textColumnMacro('localised', fn (bool $searchable = false, bool $sortable = false): TextColumn => LocalisedColumn::configure($this, $searchable, $sortable));
    }

    // Filament binds a macro to the component it is called on.
    /** @param-closure-this Field $macro */
    private static function fieldMacro(string $name, Closure $macro): void
    {
        Field::macro($name, $macro);
    }

    /** @param-closure-this TextColumn $macro */
    private static function textColumnMacro(string $name, Closure $macro): void
    {
        TextColumn::macro($name, $macro);
    }
}
