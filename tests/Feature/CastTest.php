<?php

use BlackpigCreatif\Truchement\Localised;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\SpatiePage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('reads data written by spatie/laravel-translatable without migration', function (): void {
    $spatie = SpatiePage::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    $page = Page::find($spatie->id);

    expect($page->title)->toBeInstanceOf(Localised::class)
        ->and($page->title->all())->toBe(['en' => 'Summer', 'fr' => 'Été']);
});

it('writes data spatie can still read', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    expect(SpatiePage::find($page->id)->getTranslation('title', 'fr'))->toBe('Été');
});

it('stores flat columns in spatie shape with unescaped unicode', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    $raw = DB::table('pages')->where('id', $page->id)->value('title');

    expect(json_decode($raw, true))->toBe(['en' => 'Summer', 'fr' => 'Été'])
        ->and($raw)->toContain('Été');
});

it('writes the current locale only when given a plain value', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    app()->setLocale('fr');
    $page->update(['title' => 'Été !']);

    expect($page->fresh()->title->all())->toBe(['en' => 'Summer', 'fr' => 'Été !']);
});

it('merges an array with the stored locales and removes blank ones', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été', 'nl' => 'Zomer']]);

    $page->update(['title' => ['fr' => '', 'de' => 'Sommer']]);

    expect($page->fresh()->title->all())->toBe(['en' => 'Summer', 'de' => 'Sommer', 'nl' => 'Zomer']);
});

it('accepts the marked shape on a flat column', function (): void {
    $page = Page::create(['title' => ['_t' => ['en' => 'Summer']]]);

    expect($page->fresh()->title->all())->toBe(['en' => 'Summer']);
});

it('replaces the stored value when given a Localised instance', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    $page->update(['title' => Localised::make(['de' => 'Sommer'])]);

    expect($page->fresh()->title->all())->toBe(['de' => 'Sommer']);
});

it('reads a null flat column as an empty value', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer']]);

    expect($page->fresh()->subtitle)->toBeInstanceOf(Localised::class)
        ->and($page->fresh()->subtitle->isEmpty())->toBeTrue()
        ->and(blank($page->fresh()->subtitle))->toBeTrue();
});

it('falls back to the default locale, then configured order, ignoring storage order', function (): void {
    $page = Page::create(['title' => ['fr' => 'Été', 'de' => 'Sommer']]);

    expect($page->fresh()->title->in('en'))->toBe('Été')
        ->and($page->fresh()->title->in('en', fallback: false))->toBeNull();
});

it('serialises to the current locale in JSON and to the marked shape in toArray', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);
    app()->setLocale('fr');

    expect(json_decode(json_encode($page->fresh()->title)))->toBe('Été')
        ->and($page->fresh()->toArray()['title'])->toBe(['_t' => ['en' => 'Summer', 'fr' => 'Été']]);
});

it('round-trips a structure, turning marked leaves into Localised values', function (): void {
    $page = Page::create([
        'title' => ['en' => 'T'],
        'items' => [
            ['image' => 'a.jpg', 'caption' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour']]],
            ['image' => 'b.jpg', 'caption' => ['_t' => ['en' => 'Bye']], 'tags' => [['label' => ['_t' => ['fr' => 'Étiquette']]]]],
        ],
    ]);

    $items = $page->fresh()->items;

    expect($items[0]['image'])->toBe('a.jpg')
        ->and($items[0]['caption'])->toBeInstanceOf(Localised::class)
        ->and($items[0]['caption']->in('fr'))->toBe('Bonjour')
        ->and($items[1]['tags'][0]['label']->in('fr'))->toBe('Étiquette');
});

it('leaves ambiguous-looking plain arrays alone', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'items' => [['meta' => ['en' => 'not a translation', 'fr' => 'x']]]]);

    expect($page->fresh()->items[0]['meta'])->toBe(['en' => 'not a translation', 'fr' => 'x']);
});

it('accepts Localised objects nested in an assigned structure', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'items' => [['caption' => Localised::make(['fr' => 'Bonjour', 'en' => '<p></p>'])]]]);

    $raw = json_decode(DB::table('pages')->where('id', $page->id)->value('items'), true);

    expect($raw)->toBe([['caption' => ['_t' => ['fr' => 'Bonjour']]]]);
});

it('stores an empty marked value as an object', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'items' => [['caption' => ['_t' => ['en' => '']]]]]);

    expect(DB::table('pages')->where('id', $page->id)->value('items'))->toBe('[{"caption": {"_t": {}}}]');
});

it('stores a null structure as null', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'items' => null]);

    expect($page->fresh()->items)->toBeNull()
        ->and(DB::table('pages')->where('id', $page->id)->value('items'))->toBeNull();
});

it('rejects a scalar assigned to a structure', function (mixed $value): void {
    Page::create(['title' => ['en' => 'T'], 'items' => $value]);
})->with(['a string' => ['hello'], 'an integer' => [1]])->throws(InvalidArgumentException::class);

it('serialises a structure to the marked shape', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'items' => [['caption' => ['_t' => ['en' => 'Hello']]]]]);

    expect($page->fresh()->toArray()['items'])->toBe([['caption' => ['_t' => ['en' => 'Hello']]]]);
});

it('keeps every locale through replicate()', function (): void {
    $page = Page::create([
        'title' => ['en' => 'Summer', 'fr' => 'Été'],
        'items' => [['caption' => ['_t' => ['en' => 'Hello', 'nl' => 'Hallo']]]],
    ]);

    $copy = $page->fresh()->replicate();
    $copy->save();

    expect($copy->fresh()->title->all())->toBe(['en' => 'Summer', 'fr' => 'Été'])
        ->and($copy->fresh()->items[0]['caption']->all())->toBe(['en' => 'Hello', 'nl' => 'Hallo']);
});

it('validates uniqueness per locale with Rule::unique on a JSON path', function (): void {
    Page::create(['title' => ['en' => 'T'], 'slug' => ['en' => 'summer', 'fr' => 'ete']]);

    $validate = fn (string $locale, string $slug): bool => Validator::make(
        ['slug' => $slug],
        ['slug' => [Rule::unique('pages', "slug->{$locale}")]],
    )->passes();

    expect($validate('fr', 'ete'))->toBeFalse()
        ->and($validate('en', 'ete'))->toBeTrue();
});

it('finds a record by a localised slug', function (): void {
    $page = Page::create(['title' => ['en' => 'T'], 'slug' => ['en' => 'summer', 'fr' => 'ete']]);

    expect(Page::where('slug->fr', 'ete')->first()?->is($page))->toBeTrue();
});
