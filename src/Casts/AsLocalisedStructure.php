<?php

namespace BlackpigCreatif\Truchement\Casts;

use BlackpigCreatif\Truchement\Locales;
use BlackpigCreatif\Truchement\Localised;
use BlackpigCreatif\Truchement\Support\Json;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A structure column (repeater or builder data) whose translated leaves carry a marker:
 * {"caption": {"_t": {"en": "...", "fr": "..."}}}. The data describes itself, so the model
 * declares no paths and cannot drift from the form.
 *
 * @implements CastsAttributes<array<array-key, mixed>|null, mixed>
 */
final class AsLocalisedStructure implements CastsAttributes, SerializesCastableAttributes
{
    /** @return array<array-key, mixed>|null */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        $decoded = Json::decode($value);

        return is_array($decoded) ? $this->hydrate($decoded) : null;
    }

    /** @return array<string, string|null> */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException("The localised structure [{$key}] on [" . $model::class . '] must be set to an array or null, ' . get_debug_type($value) . ' given.');
        }

        return [$key => Json::encode($this->dehydrate($value, forStorage: true))];
    }

    /** @return array<array-key, mixed>|null */
    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return is_array($value) ? $this->dehydrate($value, forStorage: false) : null;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function hydrate(array $node): array
    {
        foreach ($node as $index => $child) {
            if (Locales::isMarked($child)) {
                $node[$index] = Localised::make($child);
            } elseif (is_array($child)) {
                $node[$index] = $this->hydrate($child);
            }
        }

        return $node;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function dehydrate(array $node, bool $forStorage): array
    {
        foreach ($node as $index => $child) {
            $node[$index] = match (true) {
                $child instanceof Localised, Locales::isMarked($child) => $this->marked(Localised::make($child), $forStorage),
                is_array($child) => $this->dehydrate($child, $forStorage),
                default => $child,
            };
        }

        return $node;
    }

    /** @return array<string, mixed> */
    private function marked(Localised $value, bool $forStorage): array
    {
        // Stored as an object so a marked value with no locales encodes as {} rather than [].
        return [Locales::marker() => $forStorage ? (object) $value->all() : $value->all()];
    }
}
