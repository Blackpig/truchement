<?php

use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->fete = Page::create(['title' => ['en' => 'Summer Fair', 'fr' => "Fête d'Été"]]);
    $this->hiver = Page::create(['title' => ['en' => 'Winter', 'fr' => 'Hiver']]);
    $this->spring = Page::create(['title' => ['en' => 'Spring']]);
});

it('searches the current locale case- and accent-insensitively', function (): void {
    app()->setLocale('fr');

    expect(Page::query()->whereLocalisedLike('title', 'ETE')->pluck('id')->all())->toBe([$this->fete->id])
        ->and(Page::query()->whereLocalisedLike('title', 'fete')->pluck('id')->all())->toBe([$this->fete->id]);
});

it('searches an explicit locale', function (): void {
    expect(Page::query()->whereLocalisedLike('title', 'hiver', 'fr')->pluck('id')->all())->toBe([$this->hiver->id])
        ->and(Page::query()->whereLocalisedLike('title', 'hiver', 'en')->exists())->toBeFalse();
});

it('searches the fallback value when the locale is missing, as the table shows it', function (): void {
    app()->setLocale('fr');

    expect(Page::query()->whereLocalisedLike('title', 'spring')->pluck('id')->all())->toBe([$this->spring->id])
        ->and(Page::query()->whereLocalisedLike('title', 'spring', fallback: false)->exists())->toBeFalse();
});

it('treats LIKE wildcards in the term literally', function (): void {
    Page::create(['title' => ['en' => '100% natural']]);

    expect(Page::query()->whereLocalisedLike('title', '%')->count())->toBe(1)
        ->and(Page::query()->whereLocalisedLike('title', '_')->count())->toBe(0);
});

it('combines with other conditions through orWhereLocalisedLike', function (): void {
    expect(Page::query()->whereLocalisedLike('title', 'winter')->orWhereLocalisedLike('title', 'spring')->count())->toBe(2);
});

it('sorts by the current locale with fallback, ignoring case and accents', function (): void {
    app()->setLocale('fr');

    expect(Page::query()->orderByLocalised('title')->pluck('id')->all())->toBe([$this->fete->id, $this->hiver->id, $this->spring->id])
        ->and(Page::query()->orderByLocalised('title', 'desc')->pluck('id')->all())->toBe([$this->spring->id, $this->hiver->id, $this->fete->id]);
});

it('rejects an unsafe locale or sort direction', function (Closure $query): void {
    $query();
})->with([
    'locale' => [fn () => Page::query()->whereLocalisedLike('title', 'x', 'fr") or 1=1 -- ')->get()],
    'direction' => [fn () => Page::query()->orderByLocalised('title', 'asc; drop table pages')->get()],
])->throws(InvalidArgumentException::class);

it('works on a plain query builder', function (): void {
    expect(DB::table('pages')->whereLocalisedLike('title', 'winter', 'en')->count())->toBe(1);
});

it('shows why the collation matters: raw JSON extraction is case-sensitive on MySQL', function (): void {
    expect(Page::query()->where('title->fr', 'like', '%ete%')->exists())->toBeFalse();
});

it('searches and sorts on SQLite, case-insensitively for ASCII', function (): void {
    config(['database.connections.truchement_sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    $db = DB::connection('truchement_sqlite');
    $db->getSchemaBuilder()->create('notes', fn ($table) => [$table->id(), $table->json('title')]);
    $db->table('notes')->insert([
        ['title' => json_encode(['en' => 'Winter', 'fr' => 'Hiver'])],
        ['title' => json_encode(['en' => 'Autumn'])],
    ]);

    app()->setLocale('fr');

    expect($db->table('notes')->whereLocalisedLike('title', 'HIV')->count())->toBe(1)
        ->and($db->table('notes')->whereLocalisedLike('title', 'autumn')->count())->toBe(1)
        ->and($db->table('notes')->orderByLocalised('title')->pluck('id')->all())->toBe([2, 1]);
});

it('refuses drivers it has no expression for', function (): void {
    config(['database.connections.truchement_pgsql' => ['driver' => 'pgsql', 'database' => 'x']]);

    DB::connection('truchement_pgsql')->table('pages')->whereLocalisedLike('title', 'x');
})->throws(InvalidArgumentException::class, 'MySQL, MariaDB and SQLite only');
