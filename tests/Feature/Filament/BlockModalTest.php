<?php

use BlackpigCreatif\Truchement\Tests\Fixtures\Livewire\BlockModal;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(fn () => Repeater::fake());

it('edits a block with localised fields in a standalone Livewire form', function (): void {
    Livewire::test(BlockModal::class)
        ->call('open', 'hero', [
            'title' => ['_t' => ['en' => 'Welcome', 'fr' => 'Bienvenue', 'nl' => 'Welkom']],
            'background_image' => 'hero.jpg',
            'ctas' => [['url' => '/shop', 'label' => ['_t' => ['en' => 'Shop']]]],
        ])
        ->assertSet('blockData.title._t.fr', 'Bienvenue')
        ->set('blockData.ctas.0.label._t.fr', 'Boutique')
        ->set('blockData.subtitle._t.de', 'Untertitel')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('block-saved', function (string $name, array $params): bool {
            $data = $params['data'];

            return $data['title']['_t'] == ['en' => 'Welcome', 'fr' => 'Bienvenue', 'de' => null, 'nl' => 'Welkom']
                && $data['background_image'] === 'hero.jpg'
                && $data['ctas'][0]['label']['_t']['fr'] === 'Boutique'
                && $data['subtitle']['_t']['de'] === 'Untertitel';
        });
});

it('normalises legacy plain values', function (): void {
    Livewire::test(BlockModal::class)
        ->call('open', 'hero', [
            'title' => 'Old title',
            'body' => '<p>Old <em>body</em></p>',
            'ctas' => [['url' => '/x', 'label' => 'Go']],
        ])
        ->assertSet('blockData.title._t.en', 'Old title')
        ->assertSet('blockData.ctas.0.label._t.en', 'Go')
        ->call('save')
        ->assertDispatched('block-saved', fn (string $name, array $params): bool => str_contains($params['data']['body']['_t']['en'], '<em>body</em>'));
});

it('accepts bare locale maps, the shape Atelier v2 reconstructs from EAV', function (): void {
    Livewire::test(BlockModal::class)
        ->call('open', 'hero', ['title' => ['en' => 'Hi', 'fr' => 'Salut']])
        ->assertSet('blockData.title._t.fr', 'Salut');
});

it('validates the default locale', function (): void {
    Livewire::test(BlockModal::class)
        ->call('open', 'hero', ['title' => ['_t' => ['fr' => 'Seulement FR']]])
        ->call('save')
        ->assertHasErrors(['blockData.title._t.en' => 'required'])
        ->assertNotDispatched('block-saved');
});
