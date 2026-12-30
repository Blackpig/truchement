<?php

use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\ListPages;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Filament\Tables\Columns\TextColumn;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']));
    app()->setLocale('fr');

    $this->fete = Page::create(['title' => ['en' => 'Summer Fair', 'fr' => "Fête d'Été"]]);
    $this->hiver = Page::create(['title' => ['en' => 'Winter', 'fr' => 'Hiver']]);
    $this->spring = Page::create(['title' => ['en' => 'Spring']]);
});

it('shows the current locale with fallback', function (): void {
    Livewire::test(ListPages::class)
        ->assertSee("Fête d'Été")
        ->assertSee('Hiver')
        ->assertSee('Spring')
        ->assertDontSee('Winter');
});

it('searches the current locale case- and accent-insensitively', function (): void {
    Livewire::test(ListPages::class)
        ->searchTable('ete')
        ->assertCanSeeTableRecords([$this->fete])
        ->assertCanNotSeeTableRecords([$this->hiver, $this->spring]);
});

it('sorts by the current locale', function (): void {
    Livewire::test(ListPages::class)
        ->sortTable('title')
        ->assertCanSeeTableRecords([$this->fete, $this->hiver, $this->spring], inOrder: true)
        ->sortTable('title', 'desc')
        ->assertCanSeeTableRecords([$this->spring, $this->hiver, $this->fete], inOrder: true);
});

it('rejects relationship columns', function (): void {
    TextColumn::make('author.name')->localised();
})->throws(InvalidArgumentException::class);
