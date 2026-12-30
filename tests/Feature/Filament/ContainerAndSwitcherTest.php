<?php

use BlackpigCreatif\Truchement\Filament\Alpine;
use BlackpigCreatif\Truchement\Filament\LocalisedSwitcher;
use BlackpigCreatif\Truchement\Filament\PageLocaleSwitcher;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\EditPage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Livewire\Livewire;

it('localises fields inside layout components in container mode', function (): void {
    $repeater = Repeater::make('slides')->schema([
        Section::make([Grid::make()->schema([TextInput::make('alt'), TextInput::make('src')->url()])]),
    ])->localised();

    $section = $repeater->getDefaultChildComponents()[0];
    $grid = $section->getDefaultChildComponents()[0];
    [$alt, $src] = $grid->getDefaultChildComponents();

    expect($alt)->toBeInstanceOf(LocalisedSwitcher::class)
        ->and($src)->toBeInstanceOf(TextInput::class);
});

it('localises a repeater nested inside a builder block in container mode', function (): void {
    $builder = Builder::make('content')->blocks([
        Block::make('faq')->schema([
            Repeater::make('pairs')->schema([TextInput::make('question'), TextInput::make('position')->numeric()]),
        ]),
    ])->localised();

    $pairs = $builder->getDefaultChildComponents()[0]->getDefaultChildComponents()[0];
    [$question, $position] = $pairs->getDefaultChildComponents();

    expect($question)->toBeInstanceOf(LocalisedSwitcher::class)
        ->and($position)->toBeInstanceOf(TextInput::class);
});

it('leaves a field that is already localised alone in container mode', function (): void {
    $repeater = Repeater::make('slides')->schema([
        TextInput::make('alt')->localised(required: 'all'),
    ])->localised();

    $alt = $repeater->getDefaultChildComponents()[0];

    expect($alt)->toBeInstanceOf(LocalisedSwitcher::class)
        ->and($alt->getClones())->toHaveCount(3);
});

it('lists every configured locale in the page switcher and records the choice for the page', function (): void {
    $actions = PageLocaleSwitcher::make()->getActions();

    expect(array_map(fn (Action $action): string => $action->getLabel(), $actions))->toBe(['English', 'Français', 'Deutsch'])
        ->and($actions[1]->getAlpineClickHandler())->toBe(Alpine::setPageLocale('fr'))
        ->and(Alpine::setPageLocale('fr'))->toContain('window.truchementLocale = { path: location.pathname')
        ->and(Alpine::setPageLocale('fr'))->toContain("\$dispatch('truchement-locale'");
});

it('opens new switchers in the locale chosen for this page, falling back to the default', function (): void {
    $initial = Alpine::initialLocale();

    expect($initial)->toContain('window.truchementLocale?.path === location.pathname')
        ->and($initial)->toContain("'en'");
});

it('renders the page switcher on an edit page', function (): void {
    $this->actingAs(User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']));
    $page = Page::create(['title' => ['en' => 'Summer']]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSee('Editing language')
        ->assertSee('Français');
});
