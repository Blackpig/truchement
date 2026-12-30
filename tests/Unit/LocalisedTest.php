<?php

use BlackpigCreatif\Truchement\Localised;

it('reads a locale and falls back through the default then configured order', function (): void {
    $value = Localised::make(['de' => 'Sommer', 'fr' => 'Été']);

    expect($value->in('fr'))->toBe('Été')
        ->and($value->in('en'))->toBe('Été')
        ->and($value->in('en', fallback: false))->toBeNull();
});

it('prefers the default locale when falling back', function (): void {
    expect(Localised::make(['de' => 'Sommer', 'en' => 'Summer'])->in('fr'))->toBe('Summer');
});

it('falls back to unconfigured locales last', function (): void {
    expect(Localised::make(['nl' => 'Zomer'])->in('fr'))->toBe('Zomer');
});

it('follows the fallback config when no argument is given', function (): void {
    config(['truchement.fallback' => false]);

    expect(Localised::make(['en' => 'Summer'])->in('fr'))->toBeNull();
});

it('reads the current locale by default', function (): void {
    app()->setLocale('fr');

    expect((string) Localised::make(['en' => 'Summer', 'fr' => 'Été']))->toBe('Été');
});

it('drops blank values on make', function (): void {
    expect(Localised::make(['en' => 'Summer', 'fr' => '<p></p>', 'de' => null])->all())->toBe(['en' => 'Summer']);
});

it('unwraps the marked shape', function (): void {
    expect(Localised::make(['_t' => ['fr' => 'Été']])->all())->toBe(['fr' => 'Été']);
});

it('assigns a legacy plain value to the default locale', function (): void {
    expect(Localised::make('Summer')->all())->toBe(['en' => 'Summer'])
        ->and(Localised::make(null)->isEmpty())->toBeTrue();
});

it('returns locales in configured order regardless of input order', function (): void {
    expect(array_keys(Localised::make(['nl' => 'Zomer', 'de' => 'Sommer', 'en' => 'Summer'])->all()))->toBe(['en', 'de', 'nl']);
});

it('merges values and removes locales set blank', function (): void {
    $merged = Localised::make(['en' => 'Summer', 'fr' => 'Été'])->merge(['fr' => '', 'de' => 'Sommer']);

    expect($merged->all())->toBe(['en' => 'Summer', 'de' => 'Sommer']);
});

it('is immutable', function (): void {
    $original = Localised::make(['en' => 'Summer']);
    $original->merge(['fr' => 'Été']);

    expect($original->all())->toBe(['en' => 'Summer']);
});

it('serialises to JSON in the current locale and to an array in the marked shape', function (): void {
    app()->setLocale('fr');
    $value = Localised::make(['en' => 'Summer', 'fr' => 'Été']);

    expect(json_decode(json_encode($value)))->toBe('Été')
        ->and($value->toArray())->toBe(['_t' => ['en' => 'Summer', 'fr' => 'Été']]);
});

it('counts as blank for the blank() and filled() helpers when empty', function (): void {
    expect(blank(Localised::make([])))->toBeTrue()
        ->and(filled(Localised::make(['en' => 'x'])))->toBeTrue();
});
