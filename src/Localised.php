<?php

namespace BlackpigCreatif\Truchement;

use BlackpigCreatif\Truchement\Support\Blank;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Stringable;

/** @implements Arrayable<string, array<string, mixed>> */
final class Localised implements Arrayable, JsonSerializable, Stringable
{
    /** @param array<string, mixed> $values */
    private function __construct(private readonly array $values) {}

    /**
     * Accepts a locale map, a marked value ({"_t": {...}}), or a plain value. A plain value is
     * legacy data from before the field was translatable, so it belongs to the default locale.
     */
    public static function make(mixed $values): self
    {
        if ($values instanceof self) {
            return $values;
        }

        if (! is_array($values)) {
            return new self(Blank::check($values) ? [] : [Locales::default() => $values]);
        }

        if (Locales::isMarked($values)) {
            $values = $values[Locales::marker()];
        }

        return new self(array_filter($values, fn (mixed $value): bool => ! Blank::check($value)));
    }

    public function in(?string $locale = null, ?bool $fallback = null): mixed
    {
        $locale ??= Locales::current();
        $fallback ??= (bool) config('truchement.fallback', true);

        if ($this->has($locale) || ! $fallback) {
            return $this->values[$locale] ?? null;
        }

        // MySQL JSON re-sorts object keys, so storage order means nothing: fall back
        // through the default locale, then the configured order, then whatever is left.
        foreach ([Locales::default(), ...Locales::codes(), ...array_keys($this->values)] as $candidate) {
            if ($this->has($candidate)) {
                return $this->values[$candidate];
            }
        }

        return null;
    }

    /** @return array<string, mixed> configured locales first, in configured order */
    public function all(): array
    {
        $ordered = array_intersect_key(array_flip(Locales::codes()), $this->values);

        return array_replace($ordered, $this->values);
    }

    public function has(string $locale): bool
    {
        return ! Blank::check($this->values[$locale] ?? null);
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    /** Blank values remove their locale, so emptying an input clears it. */
    public function merge(array $values): self
    {
        $merged = $this->values;

        foreach ($values as $locale => $value) {
            if (Blank::check($value)) {
                unset($merged[$locale]);

                continue;
            }

            $merged[$locale] = $value;
        }

        return new self($merged);
    }

    /** @return array<string, array<string, mixed>> */
    public function toMarked(): array
    {
        return [Locales::marker() => $this->all()];
    }

    /** @return array<string, array<string, mixed>> the marked shape, which Filament forms hydrate from */
    public function toArray(): array
    {
        return $this->toMarked();
    }

    public function jsonSerialize(): mixed
    {
        return $this->in();
    }

    public function __toString(): string
    {
        return (string) $this->in();
    }
}
