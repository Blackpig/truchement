<?php

use BlackpigCreatif\Truchement\Filament\Alpine;
use BlackpigCreatif\Truchement\Filament\PageLocaleSwitcher;
use BlackpigCreatif\Truchement\Locales;
use BlackpigCreatif\Truchement\Tests\Fixtures\Livewire\BlockModal;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

it('renders the page switcher button and one menu item per configured locale', function (): void {
    $html = Blade::render('<x-truchement::locale-switcher />');

    expect($html)
        ->toContain('Editing language')
        ->toContain('fi-dropdown')
        ->toContain('fi-btn');

    foreach (Locales::all() as $label) {
        expect($html)->toContain($label);
    }

    expect(substr_count($html, 'fi-dropdown-list-item'))->toBeGreaterThanOrEqual(count(Locales::all()));
});

it('uses the same label and outlined button as the page switcher', function (): void {
    $group = PageLocaleSwitcher::make();

    expect(Blade::render('<x-truchement::locale-switcher />'))
        ->toContain((string) $group->getLabel())
        ->toContain('fi-btn')
        ->toContain('fi-outlined');
});

it('switches the page locale the same way the page switcher does', function (): void {
    $html = Blade::render('<x-truchement::locale-switcher />');

    foreach (Locales::codes() as $code) {
        expect($html)->toContain(e(Alpine::setPageLocale($code)));
    }
});

it('labels the button from the language file', function (): void {
    app()->setLocale('fr');

    expect(Blade::render('<x-truchement::locale-switcher />'))
        ->toContain(__('truchement::truchement.editing_language'));
});

it('passes extra attributes through', function (): void {
    expect(Blade::render('<x-truchement::locale-switcher class="mb-4" />'))
        ->toContain('mb-4');
});

it('renders beside a form in a standalone Livewire modal', function (): void {
    Livewire::test(BlockModal::class)
        ->call('open', 'hero', ['title' => ['_t' => ['en' => 'Welcome']]])
        ->assertSee(Locales::all()[Locales::codes()[1]])
        ->assertSet('blockData.title._t.en', 'Welcome');
});
