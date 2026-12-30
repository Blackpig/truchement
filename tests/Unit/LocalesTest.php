<?php

use BlackpigCreatif\Truchement\Locales;
use Illuminate\Support\Facades\Log;

beforeEach(function (): void {
    config(['truchement.locales' => null, 'app.locales' => null, 'app.available_locales' => null]);
});

it('reads code => label from truchement.locales in configured order', function (): void {
    config(['truchement.locales' => ['fr' => 'Français', 'en' => 'English']]);

    expect(Locales::all())->toBe(['fr' => 'Français', 'en' => 'English'])
        ->and(Locales::codes())->toBe(['fr', 'en']);
});

it('falls back to app.locales with a warning logged once', function (): void {
    Log::spy();
    config(['app.locales' => ['en' => 'English', 'nl' => 'Nederlands']]);

    Locales::all();
    Locales::all();

    expect(Locales::codes())->toBe(['en', 'nl']);
    Log::shouldHaveReceived('warning')->once();
});

it('normalises app.available_locales given as label => code', function (): void {
    config(['app.available_locales' => ['English' => 'en', 'Français' => 'fr']]);

    expect(Locales::all())->toBe(['en' => 'English', 'fr' => 'Français']);
});

it('normalises a plain list of codes with display names', function (): void {
    config(['app.available_locales' => ['en', 'fr']]);

    expect(Locales::codes())->toBe(['en', 'fr'])
        ->and(Locales::label('fr'))->toBe('Français');
});

it('falls back to app.locale when nothing is configured', function (): void {
    config(['app.locale' => 'nl']);

    expect(Locales::codes())->toBe(['nl']);
});

it('uses app.fallback_locale as the default unless one is configured', function (): void {
    config(['truchement.locales' => ['en' => 'English', 'fr' => 'Français'], 'app.fallback_locale' => 'fr']);

    expect(Locales::default())->toBe('fr');

    config(['truchement.default' => 'en']);

    expect(Locales::default())->toBe('en');
});

it('uses the first configured locale when the default is not configured', function (): void {
    Log::spy();
    config(['truchement.locales' => ['fr' => 'Français', 'en' => 'English'], 'truchement.default' => 'de']);

    expect(Locales::default())->toBe('fr');
    Log::shouldHaveReceived('warning')->once();
});

it('recognises only single-key marked values', function (): void {
    expect(Locales::isMarked(['_t' => ['en' => 'x']]))->toBeTrue()
        ->and(Locales::isMarked(['_t' => 'x']))->toBeFalse()
        ->and(Locales::isMarked(['_t' => ['en' => 'x'], 'other' => 1]))->toBeFalse()
        ->and(Locales::isMarked(['en' => 'x']))->toBeFalse()
        ->and(Locales::isMarked('x'))->toBeFalse();
});

it('honours a configured marker', function (): void {
    config(['truchement.marker' => '@t']);

    expect(Locales::isMarked(['@t' => ['en' => 'x']]))->toBeTrue()
        ->and(Locales::isMarked(['_t' => ['en' => 'x']]))->toBeFalse();
});
