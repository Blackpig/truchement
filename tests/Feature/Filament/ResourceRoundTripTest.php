<?php

use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\CreatePage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\EditPage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']));
    Repeater::fake();
    Builder::fake();
});

function stored(Page $page, string $column): ?array
{
    return json_decode(DB::table('pages')->where('id', $page->id)->value($column), true);
}

it('creates a flat field in spatie shape with unescaped unicode', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['_t' => ['en' => 'Summer', 'fr' => 'Été']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::first();

    expect(stored($page, 'title'))->toBe(['en' => 'Summer', 'fr' => 'Été'])
        ->and(DB::table('pages')->value('title'))->toContain('Été')
        ->and((string) $page->title)->toBe('Summer');
});

it('hydrates the edit form with every locale', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été', 'de' => 'Sommer']]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['title' => ['_t' => ['en' => 'Summer', 'fr' => 'Été', 'de' => 'Sommer']]]);
});

it('preserves a locale that is not configured in the form', function (): void {
    config(['truchement.locales' => ['en' => 'English', 'fr' => 'Français']]);
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été', 'nl' => 'Zomer']]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => ['_t' => ['en' => 'Summer!', 'fr' => 'Été!']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(stored($page, 'title'))->toBe(['en' => 'Summer!', 'fr' => 'Été!', 'nl' => 'Zomer']);
});

it('clears a locale when its input is emptied', function (): void {
    $page = Page::create(['title' => ['en' => 'Summer', 'fr' => 'Été']]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => ['_t' => ['en' => 'Summer', 'fr' => '']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(stored($page, 'title'))->toBe(['en' => 'Summer']);
});

it('requires the default locale only', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['_t' => ['en' => '', 'fr' => 'Été']]])
        ->call('create')
        ->assertHasFormErrors(['title._t.en' => 'required'])
        ->assertHasNoFormErrors(['title._t.fr', 'title._t.de']);
});

it('keeps non-required rules on every locale', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['_t' => ['en' => 'ok', 'fr' => str_repeat('x', 121)]]])
        ->call('create')
        ->assertHasFormErrors(['title._t.fr' => 'max']);
});

it('round-trips a repeater with mixed localised and plain fields, nested two deep', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['_t' => ['en' => 'T']],
            'items' => [[
                'image' => 'a.jpg',
                'caption' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour']],
                'ctas' => [['url' => '/x', 'label' => ['_t' => ['en' => 'Go', 'fr' => 'Aller']]]],
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::first();

    expect(stored($page, 'items'))->toEqual([[
        'image' => 'a.jpg',
        'caption' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour']],
        'ctas' => [['url' => '/x', 'label' => ['_t' => ['en' => 'Go', 'fr' => 'Aller']]]],
    ]]);

    app()->setLocale('fr');

    expect((string) $page->items[0]['caption'])->toBe('Bonjour')
        ->and((string) $page->items[0]['ctas'][0]['label'])->toBe('Aller');

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['items.0.caption' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour', 'de' => null]]])
        ->assertSchemaStateSet(['items.0.ctas.0.label' => ['_t' => ['en' => 'Go', 'fr' => 'Aller', 'de' => null]]]);
});

it('keeps each item\'s translations attached through reorder, add and delete', function (): void {
    $page = Page::create([
        'title' => ['en' => 'T'],
        'items' => [
            ['image' => 'a.jpg', 'caption' => ['_t' => ['en' => 'A', 'fr' => 'A-fr', 'de' => 'A-de']], 'ctas' => []],
            ['image' => 'b.jpg', 'caption' => ['_t' => ['en' => 'B', 'fr' => 'B-fr', 'de' => 'B-de']], 'ctas' => []],
            ['image' => 'c.jpg', 'caption' => ['_t' => ['en' => 'C', 'fr' => 'C-fr', 'de' => 'C-de']], 'ctas' => []],
        ],
    ]);

    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

    $component->set('data.items', [
        2 => $component->get('data.items.2'),
        0 => $component->get('data.items.0'),
        3 => ['image' => 'd.jpg', 'caption' => ['_t' => ['en' => 'D', 'fr' => null, 'de' => null]], 'ctas' => []],
    ])->call('save')->assertHasNoFormErrors();

    expect(array_map(fn (array $item): array => [$item['image'], $item['caption']['_t']], stored($page, 'items')))->toEqual([
        ['c.jpg', ['en' => 'C', 'fr' => 'C-fr', 'de' => 'C-de']],
        ['a.jpg', ['en' => 'A', 'fr' => 'A-fr', 'de' => 'A-de']],
        ['d.jpg', ['en' => 'D']],
    ]);
});

it('keeps unconfigured locales inside repeater items', function (): void {
    config(['truchement.locales' => ['en' => 'English', 'fr' => 'Français']]);

    $page = Page::create([
        'title' => ['en' => 'T'],
        'items' => [['image' => 'a.jpg', 'caption' => ['_t' => ['en' => 'A', 'fr' => 'A-fr', 'nl' => 'A-nl']], 'ctas' => []]],
    ]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['items' => [['image' => 'a.jpg', 'caption' => ['_t' => ['en' => 'A2', 'fr' => 'A2-fr']], 'ctas' => []]]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(stored($page, 'items')[0]['caption']['_t'])->toBe(['en' => 'A2', 'fr' => 'A2-fr', 'nl' => 'A-nl']);
});

it('requires the default locale inside nested repeater items', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['_t' => ['en' => 'T']],
            'items' => [['image' => 'a.jpg', 'caption' => ['_t' => ['en' => '', 'fr' => 'Bonjour']], 'ctas' => []]],
        ])
        ->call('create')
        ->assertHasFormErrors(['items.0.caption._t.en' => 'required'])
        ->assertHasNoFormErrors(['items.0.caption._t.fr']);
});

it('round-trips a builder with a rich editor and a nested repeater', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['_t' => ['en' => 'T']],
            'content' => [
                ['type' => 'text', 'data' => [
                    'heading' => ['_t' => ['en' => 'Intro', 'fr' => 'Intro FR']],
                    'body' => ['_t' => ['en' => '<p>Hello <strong>world</strong></p>', 'fr' => '<p>Bonjour</p>']],
                ]],
                ['type' => 'faq', 'data' => ['pairs' => [
                    ['question' => ['_t' => ['en' => 'Why?', 'fr' => 'Pourquoi ?']], 'answer' => ['_t' => ['en' => 'Because.']]],
                ]]],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::first();
    $content = stored($page, 'content');

    expect($content[0]['data']['heading']['_t'])->toBe(['en' => 'Intro', 'fr' => 'Intro FR'])
        ->and($content[0]['data']['body']['_t']['en'])->toContain('<strong>world</strong>')
        ->and($content[1]['data']['pairs'][0]['question']['_t'])->toBe(['en' => 'Why?', 'fr' => 'Pourquoi ?'])
        ->and($content[1]['data']['pairs'][0]['answer']['_t'])->toBe(['en' => 'Because.']);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(stored($page, 'content'))->toBe($content);
});

it('does not store an empty rich editor as a locale', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['_t' => ['en' => 'T']],
            'content' => [['type' => 'text', 'data' => [
                'heading' => ['_t' => ['en' => 'H']],
                'body' => ['_t' => ['en' => '<p>Body</p>', 'fr' => '<p></p>', 'de' => '<p>&nbsp;</p>']],
            ]]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(array_keys(stored(Page::first(), 'content')[0]['data']['body']['_t']))->toBe(['en']);
});

it('normalises a legacy plain value when a field becomes localised', function (): void {
    $page = Page::create(['title' => ['en' => 'T']]);

    DB::table('pages')->where('id', $page->id)->update([
        'items' => json_encode([['image' => 'a.jpg', 'caption' => 'Legacy caption', 'ctas' => []]]),
        'content' => json_encode([['type' => 'text', 'data' => ['heading' => 'Old heading', 'body' => '<p>Old body</p>']]]),
    ]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['items.0.caption' => ['_t' => ['en' => 'Legacy caption', 'fr' => null, 'de' => null]]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(stored($page, 'items')[0]['caption'])->toBe(['_t' => ['en' => 'Legacy caption']])
        ->and(stored($page, 'content')[0]['data']['heading'])->toBe(['_t' => ['en' => 'Old heading']])
        ->and(stored($page, 'content')[0]['data']['body']['_t']['en'])->toContain('Old body');
});
