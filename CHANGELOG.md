# Changelog

All notable changes to `blackpig-creatif/truchement` will be documented in this file.

## v1.0.0 - 2026-12-30

- `AsLocalised` cast (spatie-compatible flat JSON) and `AsLocalised::structure()` for repeater and builder data.
- `Localised` value object with configurable fallback to the default locale.
- `->localised()` on Filament form fields, with an affix locale button or label menu per field.
- Container mode on Repeater and Builder, recursive, with `except`.
- `PageLocaleSwitcher` header action.
- `<x-truchement::locale-switcher />` Blade component: the same button and menu as `PageLocaleSwitcher`, for modals, slide-overs and any place without a page header.
- `TextColumn::localised()` with JSON-aware search and sort.
- `whereLocalisedLike`, `orWhereLocalisedLike` and `orderByLocalised` query macros for MySQL, MariaDB and SQLite.
- Guard against localising an attribute that still uses spatie `HasTranslations`.
- English and French translations.
