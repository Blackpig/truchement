<?php

namespace BlackpigCreatif\Truchement\Casts;

use BlackpigCreatif\Truchement\Locales;
use BlackpigCreatif\Truchement\Localised;
use BlackpigCreatif\Truchement\Support\Json;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A flat column holding one locale map, stored in spatie's shape ({"en": "...", "fr": "..."}),
 * so data written by spatie/laravel-translatable reads without migration and the other way round.
 *
 * @implements CastsAttributes<Localised, mixed>
 */
final class AsLocalised implements CastsAttributes, SerializesCastableAttributes
{
    public static function structure(): string
    {
        return AsLocalisedStructure::class;
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): Localised
    {
        return Localised::make(Json::decode($value));
    }

    /**
     * Writes merge with the stored value, as spatie does: a locale missing from the payload is
     * kept, a blank one is removed, and a plain value writes the current locale only.
     *
     * @return array<string, string>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $existing = Localised::make(Json::decode($attributes[$key] ?? null));

        $updated = match (true) {
            $value instanceof Localised => $value,
            is_array($value) => $existing->merge(Locales::isMarked($value) ? $value[Locales::marker()] : $value),
            default => $existing->merge([Locales::current() => $value]),
        };

        return [$key => Json::encode((object) $updated->all())];
    }

    /** @return array<string, array<string, mixed>> */
    public function serialize(Model $model, string $key, mixed $value, array $attributes): array
    {
        return Localised::make($value)->toMarked();
    }
}
