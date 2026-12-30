# Truchement

Translatable fields for Filament v5, at any depth: flat columns, repeaters, nested repeaters and builders. No dependency on spatie/laravel-translatable or lara-zeus.

Flat columns store the same JSON shape as spatie/laravel-translatable (`{"en": "...", "fr": "..."}`), so existing data needs no migration.

## Requirements

- PHP 8.4, Laravel 12 or 13, Filament 5
- MySQL 8, MariaDB or SQLite. The query helpers and the searchable/sortable table column throw on other drivers.

## Installation

```bash
composer require blackpig-creatif/truchement
php artisan vendor:publish --tag="truchement-config"
```

## Configuration

```php
// config/truchement.php
return [
    'locales' => ['en' => 'English', 'fr' => 'Français', 'nl' => 'Nederlands'],
    'default' => null,      // null uses app.fallback_locale
    'marker' => '_t',
    'fallback' => true,     // read the default locale when the requested one is empty
    'collation' => 'utf8mb4_unicode_ci',
    'affix' => true,        // locale button inside text inputs rather than a label menu
];
```

`locales` accepts `code => label`, `label => code` or a plain list of codes (labels then come from intl). When it is null, Truchement reads `app.locales`, then `app.available_locales`, then `app.locale`, and logs a warning once per request.

## Casts

```php
use BlackpigCreatif\Truchement\Casts\AsLocalised;

protected function casts(): array
{
    return [
        'title' => AsLocalised::class,              // flat: {"en": "...", "fr": "..."}
        'benefits' => AsLocalised::structure(),     // nested: [{"benefit": {"_t": {"en": "..."}}}]
    ];
}
```

A flat attribute reads as a `Localised` value object:

```php
$page->title->in();                    // current locale, falling back to the default
$page->title->in('fr', fallback: false);
$page->title->all();                   // ['en' => '...', 'fr' => '...']
(string) $page->title;                 // current locale
```

Writing a string sets the current locale only. Writing an array merges into the stored value, and a blank value removes that locale:

```php
$page->title = 'Bonjour';              // with app()->getLocale() === 'fr'
$page->title = ['nl' => 'Hallo', 'de' => ''];
```

Structure columns hydrate every marked value to a `Localised`, wherever it sits.

`Model::toArray()` returns the stored, marked shape (Filament fills forms from it). A `Localised` inside `json_encode()` on its own serialises to the current locale string.

Unique rules work on a locale path as they are: `Rule::unique('pages', 'slug->fr')`.

## Forms

```php
TextInput::make('title')->required()->localised();
```

The field is cloned once per locale. Only one clone is visible at a time; text inputs get a locale button in their suffix, other fields get a locale menu after the label. Configure the field as usual before or after `->localised()`.

```php
TextInput::make('slug')->localised(required: false);   // no locale required
TextInput::make('title')->localised(required: ['en', 'fr']);
```

`required: 'default'` (the default) makes a `->required()` field required in the default locale only.

Supported fields: `TextInput` (text and search), `Textarea`, `RichEditor`, `MarkdownEditor`. `Select`, `CheckboxList`, `TagsInput`, `KeyValue` and `FileUpload` throw.

### `$get` and `$set`

Inside a localised field, `$get` and `$set` resolve relative to the locale map. Reach siblings with `../`:

```php
TextInput::make('strapline')
    ->required(fn (Get $get): bool => filled($get('../headline._t.en')))
    ->localised();
```

Layout, visibility and dehydration (`columnSpan()`, `hidden()`, `visible()`, `dehydrated()` and so on) apply to the field as a whole, so `$get` in those closures reaches siblings without `../`:

```php
TextInput::make('caption')
    ->visible(fn (Get $get): bool => filled($get('image')))
    ->localised();
```

### Repeaters and builders

Call `->localised()` on the container after its schema is set. Every eligible child is localised, at any depth. `except` skips fields by name:

```php
Repeater::make('slides')
    ->schema([
        TextInput::make('src'),
        TextInput::make('caption'),
    ])
    ->localised(except: ['src']);
```

The column needs the structure cast.

### Page switcher

Add the switcher to a page header to flip every field on the page at once:

```php
use BlackpigCreatif\Truchement\Filament\PageLocaleSwitcher;

protected function getHeaderActions(): array
{
    return [PageLocaleSwitcher::make()];
}
```

A validation error in a hidden locale flips that field to the locale with the error.

For a modal, slide-over or any other place without a page header, render the same switcher as a Blade component:

```blade
<x-truchement::locale-switcher />
```

It renders the same outlined "Editing language" button and locale menu as `PageLocaleSwitcher`, and flips every localised field on the page. It sets the same page-wide locale, so the two stay in step, and it passes extra attributes through (`<x-truchement::locale-switcher class="mb-4" />`).

## Tables

```php
TextColumn::make('title')->localised(searchable: true, sortable: true);
```

Shows the current locale. Pass the flags to the macro rather than chaining `->searchable()` or `->sortable()`, which would replace the JSON-aware query. Relationship columns are not supported.

## Queries

```php
Page::query()->whereLocalisedLike('title', 'bonjour')->get();
Page::query()->orderByLocalised('title', 'desc', locale: 'fr')->get();
```

Both default to the current locale and fall back to the default locale when `fallback` is on. On MySQL and MariaDB they match case- and accent-insensitively using the configured collation.

## Migrating from spatie/laravel-translatable

1. Remove `HasTranslations` and the `$translatable` property.
2. Cast each attribute with `AsLocalised::class`.
3. Replace `getTranslation('title', 'fr', false)` with `$model->title->in('fr', fallback: false)`.
4. Replace lara-zeus resource concerns and `LocaleSwitcher` actions with `->localised()` and `PageLocaleSwitcher`.

Truchement throws if a field is localised on an attribute that still uses `HasTranslations`, because spatie would hydrate a single locale and the others would be lost on save. Both packages can stay installed side by side for other models.

Nested translatable arrays in the spatie shape (`{"en": [...], "fr": [...]}`) need reshaping into the structure shape. That migration is app-specific.

## Testing

```bash
mysql -uroot -e 'create database truchement_testing'
composer test
```

## License

The MIT License (MIT). See [License File](LICENSE.md).
