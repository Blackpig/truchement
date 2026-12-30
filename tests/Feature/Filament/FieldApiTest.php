<?php

use BlackpigCreatif\Truchement\Filament\LocalisedSwitcher;
use BlackpigCreatif\Truchement\Tests\Fixtures\Livewire\BlockModal;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Livewire\Livewire;

beforeEach(function (): void {
    Repeater::fake();
    Builder::fake();
});

function forwarding(array $data = []): mixed
{
    return Livewire::test(BlockModal::class)->call('open', 'forwarding', $data + [
        'headline' => ['_t' => ['en' => 'Hi']],
        'strapline' => ['_t' => ['en' => 'Strap']],
    ]);
}

function readLayout(Component $component, string $property): mixed
{
    return (fn (): mixed => $this->{$property})->call($component);
}

it('forwards field methods called after ->localised() to every locale', function (): void {
    forwarding(['headline' => ['_t' => ['en' => 'Hi', 'fr' => 'Bien trop long']]])
        ->call('save')
        ->assertHasErrors(['blockData.headline._t.fr' => 'max'])
        ->assertHasNoErrors(['blockData.headline._t.de']);
});

it('forwards ->required() to the default locale only', function (): void {
    forwarding(['headline' => ['_t' => ['fr' => 'Salut']]])
        ->call('save')
        ->assertHasErrors(['blockData.headline._t.en' => 'required'])
        ->assertHasNoErrors(['blockData.headline._t.fr']);
});

it('keeps a required closure set before ->localised() live, with sibling paths one level up', function (): void {
    forwarding(['headline' => ['_t' => ['en' => 'Hi']], 'strapline' => ['_t' => []]])
        ->call('save')
        ->assertHasErrors(['blockData.strapline._t.en' => 'required']);

    forwarding(['headline' => ['_t' => ['fr' => 'Salut']], 'strapline' => ['_t' => []]])
        ->call('save')
        ->assertHasNoErrors(['blockData.strapline._t.en']);
});

it('names the locale in validation messages', function (): void {
    forwarding(['headline' => ['_t' => ['fr' => 'Salut']]])
        ->call('save')
        ->assertSee('Headline (EN)');
});

it('renders forwarded attributes, the developer suffix action and the locale cycle together', function (): void {
    $html = forwarding()->html();

    expect($html)->toContain('placeholder="Headline"')
        ->and($html)->toContain('data-dev="kept"')
        ->and($html)->toContain('Dev')
        ->and($html)->toContain('Switch to Français')
        ->and($html)->toContain('aria-label="Language: English. Switch to Français"')
        ->and($html)->toContain('x-on:truchement-locale.window');
});

it('keeps developer afterLabel content next to the locale menu', function (): void {
    $html = forwarding()->html();

    expect(substr_count($html, 'Help'))->toBe(3)
        ->and($html)->toContain('Show every field in FR');
});

it('keeps a label closure and a custom state path', function (): void {
    forwarding(['custom_heading' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour']]])
        ->assertSee('Dynamic label')
        ->call('save')
        ->assertDispatched('block-saved', fn (string $name, array $params): bool => $params['data']['custom_heading']['_t']['fr'] === 'Bonjour');
});

it('does not save a tampered value on a disabled field', function (): void {
    forwarding(['locked' => ['_t' => ['en' => 'Original']]])
        ->set('blockData.locked._t.en', 'Tampered')
        ->call('save')
        ->assertDispatched('block-saved', fn (string $name, array $params): bool => ($params['data']['locked']['_t']['en'] ?? null) !== 'Tampered');
});

it('answers getters from the default locale clone and returns the field name', function (): void {
    $switcher = TextInput::make('title')->maxLength(50)->localised();

    expect($switcher)->toBeInstanceOf(LocalisedSwitcher::class)
        ->and($switcher->getName())->toBe('title')
        ->and($switcher->getMaxLength())->toBe(50);
});

it('treats layout methods the same before and after ->localised()', function (string $method, array $arguments, string $property): void {
    $before = TextInput::make('title')->{$method}(...$arguments)->localised();
    $after = TextInput::make('title')->localised()->{$method}(...$arguments);
    $untouched = TextInput::make('title')->localised();

    expect(readLayout($before, $property))->toBe(readLayout($after, $property))
        ->and(readLayout($before, $property))->not->toBe(readLayout($untouched, $property));

    foreach ($before->getClones() as $clone) {
        expect(readLayout($clone, $property))->toBe(readLayout($untouched, $property));
    }
})->with([
    'columnSpanFull' => ['columnSpanFull', [], 'columnSpan'],
    'columnSpan' => ['columnSpan', [['md' => 2]], 'columnSpan'],
    'columnStart' => ['columnStart', [2], 'columnStart'],
    'columnOrder' => ['columnOrder', [3], 'columnOrder'],
    'grow' => ['grow', [false], 'canGrow'],
    'maxWidth' => ['maxWidth', ['md'], 'maxWidth'],
    'liberatedFromContainerGrid' => ['liberatedFromContainerGrid', [], 'isLiberatedFromContainerGrid'],
    'hidden' => ['hidden', [], 'isHidden'],
    'visible' => ['visible', [false], 'isVisible'],
    'hiddenJs' => ['hiddenJs', ['true'], 'hiddenJs'],
    'visibleJs' => ['visibleJs', ['false'], 'visibleJs'],
    'dehydrated' => ['dehydrated', [false], 'isDehydrated'],
    'dehydratedWhenHidden' => ['dehydratedWhenHidden', [], 'isDehydratedWhenHidden'],
]);

it('resolves $get among siblings in a visible closure set before ->localised()', function (): void {
    forwarding()->assertDontSee('Byline');

    forwarding(['headline' => ['_t' => ['en' => 'Hi', 'fr' => 'Salut']]])->assertSee('Byline');
});

it('resolves $get among siblings in a visible closure on a field localised by its container', function (): void {
    forwarding(['slides' => [['src' => 'plain.jpg']]])->assertDontSee('Credit');

    forwarding(['slides' => [['src' => 'credited.jpg']]])->assertSee('Credit');
});

it('leaves a field out of the saved data when dehydrated(false) comes before ->localised()', function (): void {
    forwarding(['scratch' => ['_t' => ['en' => 'Draft', 'nl' => 'Kladje']]])
        ->call('save')
        ->assertDispatched('block-saved', fn (string $name, array $params): bool => ! array_key_exists('scratch', $params['data']));
});

it('rejects methods that would break the clones', function (string $method, array $arguments): void {
    TextInput::make('title')->localised()->{$method}(...$arguments);
})->with([
    'name' => ['name', ['other']],
    'localised twice' => ['localised', []],
])->throws(LogicException::class);

it('rejects fields with no per-locale meaning', function (string $class): void {
    $class::make('x')->localised();
})->with([Select::class, TagsInput::class, KeyValue::class])->throws(InvalidArgumentException::class);

it('localises every eligible field inside a repeater, recursively, honouring except', function (): void {
    forwarding(['slides' => [[
        'src' => 'a.jpg',
        'alt' => 'Alt',
        'order' => 1,
        'email' => 'x@y.z',
        'align' => 'l',
        'dark' => true,
        'caption' => '<p>Cap</p>',
        'links' => [['href' => 'https://x.test', 'text' => 'Read']],
    ]]])
        ->set('blockData.slides.0.alt._t.fr', 'Texte alt')
        ->set('blockData.slides.0.links.0.text._t.fr', 'Lire')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('block-saved', function (string $name, array $params): bool {
            $slide = $params['data']['slides'][0];

            return $slide['src'] === 'a.jpg'
                && $slide['alt']['_t']['en'] === 'Alt' && $slide['alt']['_t']['fr'] === 'Texte alt'
                && $slide['order'] == 1
                && $slide['email'] === 'x@y.z'
                && $slide['align'] === 'l' && $slide['dark'] === true
                && str_contains($slide['caption']['_t']['en'], 'Cap')
                && $slide['links'][0]['href'] === 'https://x.test'
                && $slide['links'][0]['text']['_t']['fr'] === 'Lire';
        });
});

it('keeps required-in-default-only for fields localised by a container', function (): void {
    forwarding(['slides' => [['src' => 'a.jpg', 'alt' => ['_t' => ['fr' => 'Seulement FR']], 'links' => []]]])
        ->call('save')
        ->assertHasErrors(['blockData.slides.0.alt._t.en' => 'required'])
        ->assertHasNoErrors(['blockData.slides.0.alt._t.fr']);
});

it('localises builder block fields, honouring except', function (): void {
    forwarding(['sections' => [['type' => 'quote', 'data' => ['author' => 'Camus', 'quote' => 'Il faut imaginer...']]]])
        ->call('save')
        ->assertDispatched('block-saved', function (string $name, array $params): bool {
            $data = $params['data']['sections'][0]['data'];

            return $data['author'] === 'Camus' && $data['quote']['_t']['en'] === 'Il faut imaginer...';
        });
});

it('rejects ->localised() on a repeater before ->schema()', function (): void {
    Repeater::make('x')->localised();
})->throws(InvalidArgumentException::class);

it('scopes the switcher state around every locale clone', function (): void {
    $dom = new DOMDocument;
    @$dom->loadHTML(forwarding()->html());
    $xpath = new DOMXPath($dom);

    $scope = $xpath->query('//*[@*[name()="x-on:truchement-locale.window"]][.//input[@*[starts-with(name(), "wire:model")][contains(., "headline._t.en")]]]');

    expect($scope->length)->toBe(1)
        ->and($scope->item(0)->getAttribute('x-data'))->toContain('locale')
        ->and($xpath->query('.//*[@x-show]', $scope->item(0))->length)->toBe(3);
});
