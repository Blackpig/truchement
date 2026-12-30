<?php

use BlackpigCreatif\Truchement\Filament\LocalisedSwitcher;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\SpatiePages\Pages\EditSpatiePage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\SpatiePage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Group;
use Livewire\Livewire;

it('refuses to edit an attribute that spatie/laravel-translatable still owns', function (): void {
    $this->actingAs(User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']));
    $page = SpatiePage::create(['title' => ['en' => 'Summer', 'nl' => 'Zomer']]);

    Livewire::test(EditSpatiePage::class, ['record' => $page->getRouteKey()]);
})->throws(Exception::class, 'uses spatie/laravel-translatable');

it('classifies every setter Field and Group share, so new Filament methods cannot land on the wrapper unnoticed', function (): void {
    $publicMethods = fn (string $class): array => collect((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC))
        ->reject(fn (ReflectionMethod $method): bool => $method->isStatic())
        ->map(fn (ReflectionMethod $method): string => $method->getName())
        ->all();

    $runtime = '/^(__|get|is|has|should|can[A-Z]|call|cache|clear|flush|prepare|make|resolve|render|to[A-Z]|apply|hydrate|dehydrateState$|loadState|saveRelationships$|replaceRecord|evaluate|configure)/';

    $unclassified = collect(array_intersect($publicMethods(Field::class), $publicMethods(Group::class)))
        ->reject(fn (string $method): bool => preg_match($runtime, $method) === 1)
        ->diff([...LocalisedSwitcher::FORWARDED_METHODS, ...LocalisedSwitcher::WRAPPER_METHODS])
        ->values()
        ->all();

    expect($unclassified)->toBe([]);
});

it('overrides every forwarded shared method on the switcher itself', function (): void {
    foreach (LocalisedSwitcher::FORWARDED_METHODS as $method) {
        expect((new ReflectionMethod(LocalisedSwitcher::class, $method))->getDeclaringClass()->getName())
            ->toBe(LocalisedSwitcher::class, "{$method} is listed as forwarded but not overridden");
    }
});
