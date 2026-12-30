<?php

namespace BlackpigCreatif\Truchement;

use Illuminate\Support\Facades\Log;
use Locale;

final class Locales
{
    private const string CODE_PATTERN = '/^[a-z]{2,3}([_-][A-Za-z]{2,4})?$/';

    private const array LEGACY_SOURCES = ['app.locales', 'app.available_locales'];

    /** @var array<string, true> */
    private array $warned = [];

    /** @return array<string, string> code => label, in configured order */
    public static function all(): array
    {
        $configured = config('truchement.locales');

        if (filled($configured)) {
            return self::normalise($configured);
        }

        foreach (self::LEGACY_SOURCES as $key) {
            $legacy = config($key);

            if (is_array($legacy) && $legacy !== []) {
                self::instance()->warnOnce($key, "Truchement is reading locales from [{$key}]. Set truchement.locales instead.");

                return self::normalise($legacy);
            }
        }

        return self::normalise([config('app.locale')]);
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function label(string $code): string
    {
        return self::all()[$code] ?? self::displayName($code);
    }

    public static function default(): string
    {
        $default = config('truchement.default') ?? config('app.fallback_locale');
        $codes = self::codes();

        if (in_array($default, $codes, true)) {
            return $default;
        }

        self::instance()->warnOnce('default', "Truchement default locale [{$default}] is not a configured locale. Using [{$codes[0]}].");

        return $codes[0];
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function marker(): string
    {
        return config('truchement.marker', '_t');
    }

    public static function isMarked(mixed $value): bool
    {
        $marker = self::marker();

        return is_array($value)
            && count($value) === 1
            && array_key_exists($marker, $value)
            && is_array($value[$marker]);
    }

    /**
     * Client apps hold locales in three shapes: code => label, label => code, or a plain list.
     *
     * @param  array<array-key, mixed>  $locales
     * @return array<string, string>
     */
    private static function normalise(array $locales): array
    {
        if (array_is_list($locales)) {
            return collect($locales)
                ->mapWithKeys(fn (string $code): array => [$code => self::displayName($code)])
                ->all();
        }

        $keysAreCodes = collect($locales)->keys()->every(fn (mixed $key): bool => is_string($key) && preg_match(self::CODE_PATTERN, $key) === 1);
        $valuesAreCodes = collect($locales)->every(fn (mixed $value): bool => is_string($value) && preg_match(self::CODE_PATTERN, $value) === 1);

        return ! $keysAreCodes && $valuesAreCodes ? array_flip($locales) : $locales;
    }

    private static function displayName(string $code): string
    {
        if (! class_exists(Locale::class)) {
            return strtoupper($code);
        }

        return mb_convert_case(Locale::getDisplayLanguage($code, $code), MB_CASE_TITLE);
    }

    private static function instance(): self
    {
        return app(self::class);
    }

    private function warnOnce(string $key, string $message): void
    {
        if (isset($this->warned[$key])) {
            return;
        }

        $this->warned[$key] = true;

        Log::warning($message);
    }
}
