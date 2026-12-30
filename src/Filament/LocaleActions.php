<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Locales;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Components\Utilities\Get;

final class LocaleActions
{
    // Affix slots take single Actions only (an ActionGroup fatals), so the affix cycles.
    public static function cycle(string $name, string $current): Action
    {
        $codes = Locales::codes();
        $next = $codes[(array_search($current, $codes, true) + 1) % count($codes)];
        $switchTo = __('truchement::truchement.switch_to', ['locale' => Locales::label($next)]);

        return Action::make("truchement-{$name}-cycle")
            ->label(strtoupper($current))
            ->tooltip($switchTo)
            ->extraAttributes([
                'aria-label' => __('truchement::truchement.affix_label', ['current' => Locales::label($current), 'next' => Locales::label($next)]),
            ])
            ->link()
            ->color(fn (Get $get): string => filled($get(Locales::marker() . ".{$current}")) ? 'primary' : 'gray')
            ->alpineClickHandler(Alpine::setFieldLocale($next));
    }

    public static function menu(string $name, string $current): ActionGroup
    {
        $actions = [];

        foreach (Locales::all() as $code => $label) {
            $actions[] = Action::make("truchement-{$name}-{$code}")
                ->label($label)
                ->icon(fn (Get $get): ?string => filled($get(Locales::marker() . ".{$code}")) ? 'heroicon-m-check' : null)
                ->color($code === $current ? 'primary' : 'gray')
                ->alpineClickHandler(Alpine::setFieldLocale($code));
        }

        $actions[] = ActionGroup::make([
            Action::make("truchement-{$name}-all")
                ->label(__('truchement::truchement.show_every_field_in', ['locale' => strtoupper($current)]))
                ->icon('heroicon-m-language')
                ->alpineClickHandler(Alpine::setPageLocale($current)),
        ])->dropdown(false);

        return ActionGroup::make($actions)
            ->label(strtoupper($current))
            ->icon('heroicon-m-language')
            ->button()
            ->outlined()
            ->size('xs')
            ->color('gray');
    }
}
