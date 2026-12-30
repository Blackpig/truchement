<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Locales;
use Illuminate\Support\Js;

// Alpine expressions shared by the switcher and the locale actions. The page-level choice is
// kept on window, keyed to the path, so a repeater item or modal rendered later opens in it,
// while wire:navigate to another page doesn't carry it over.
final class Alpine
{
    public const string EVENT = 'truchement-locale';

    public static function initialLocale(): string
    {
        $default = Js::from(Locales::default());
        $codes = Js::from(Locales::codes());

        return "(window.truchementLocale?.path === location.pathname && {$codes}.includes(window.truchementLocale.code) ? window.truchementLocale.code : {$default})";
    }

    public static function switcherData(): string
    {
        return '{ locale: ' . self::initialLocale() . ' }';
    }

    public static function setPageLocale(string $code): string
    {
        $code = Js::from($code);

        return "window.truchementLocale = { path: location.pathname, code: {$code} }; \$dispatch('" . self::EVENT . "', { locale: {$code} })";
    }

    public static function setFieldLocale(string $code): string
    {
        return 'locale = ' . Js::from($code);
    }
}
