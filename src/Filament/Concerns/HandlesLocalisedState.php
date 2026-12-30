<?php

namespace BlackpigCreatif\Truchement\Filament\Concerns;

use BlackpigCreatif\Truchement\Locales;
use BlackpigCreatif\Truchement\Localised;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait HandlesLocalisedState
{
    // Children hydrate before the parent's afterStateHydrated hook, so a legacy plain value or a
    // bare locale map must be normalised here, before child state casts (RichEditor) see it.
    public function hydrateState(?array &$hydratedDefaultState, bool $shouldCallHydrationHooks = true, bool $shouldApplyStateCasts = true, array &$appliedStateCastPaths = []): void
    {
        $this->guardAgainstSpatieAttribute();

        if ($hydratedDefaultState === null) {
            $state = $this->getRawState();

            if (! Locales::isMarked($state)) {
                $this->rawState(Localised::make($state)->toMarked());
            }
        }

        parent::hydrateState($hydratedDefaultState, $shouldCallHydrationHooks, $shouldApplyStateCasts, $appliedStateCastPaths);
    }

    // Filament dehydrates only paths owned by rendered children, so a locale the data has but the
    // config doesn't (data has "nl", the form shows en/fr) would be dropped. Carry it through.
    public function getStateToDehydrate(mixed $state): array
    {
        $marker = Locales::marker();
        $raw = $this->getRawState();
        $values = is_array($state[$marker] ?? null) ? $state[$marker] : [];
        $configured = Locales::codes();

        foreach (Locales::isMarked($raw) ? $raw[$marker] : [] as $code => $value) {
            if (! in_array($code, $configured, true)) {
                $values[$code] = $value;
            }
        }

        return [$this->getStatePath() => [$marker => $values]];
    }

    // spatie's accessor hands the form a plain current-locale string, so saving would keep one
    // locale and drop the rest. Fail loudly instead.
    private function guardAgainstSpatieAttribute(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof Model || ! method_exists($record, 'isTranslatableAttribute')) {
            return;
        }

        $rootPath = $this->getRootContainer()->getStatePath();
        $attribute = $this->getStatePath(isAbsolute: false);

        if ($this->getStatePath() !== ltrim("{$rootPath}.{$attribute}", '.')) {
            return;
        }

        if ($record->isTranslatableAttribute($attribute)) {
            throw new LogicException('[' . $record::class . "::{$attribute}] uses spatie/laravel-translatable. Replace HasTranslations with the AsLocalised cast before using ->localised() on it.");
        }
    }
}
