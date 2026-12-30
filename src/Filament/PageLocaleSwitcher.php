<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Locales;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

final class PageLocaleSwitcher
{
    public static function make(): ActionGroup
    {
        $actions = [];

        foreach (Locales::all() as $code => $label) {
            $actions[] = Action::make("truchement-page-{$code}")
                ->label($label)
                ->alpineClickHandler(Alpine::setPageLocale($code));
        }

        return ActionGroup::make($actions)
            ->label(__('truchement::truchement.editing_language'))
            ->icon('heroicon-m-language')
            ->button()
            ->outlined()
            ->color('gray');
    }
}
