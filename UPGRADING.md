# Moving to Truchement

How to move an app from spatie/laravel-translatable and lara-zeus/spatie-translatable to Truchement.

**Flat columns need no data migration.** Truchement reads and writes the same JSON as spatie (`{"en": "...", "fr": "..."}`). The work is in the code, because a translated attribute is now a `Localised` object instead of a string.

You can move one model at a time. Both packages can stay installed, as long as a model uses only one of them.

## 1. Set the languages

```bash
composer require blackpig-creatif/truchement
php artisan vendor:publish --tag="truchement-config"
```

```php
// config/truchement.php
'locales' => ['en' => 'English', 'fr' => 'Français'],
```

List every language the lara-zeus plugin had in `defaultLocales()`. Text stored in a language that isn't listed is kept, but editors can't see it.

## 2. Find the code to change

```bash
# Models, resources and pages
grep -rnE "HasTranslations|LaraZeus|LocaleSwitcher|activeLocale" app tests

# Calls to spatie's methods
grep -rnE "(get|set|replace|forget|has)(All)?Translations?\(|getTranslatedLocales|translate\(|whereLocales?\(|whereJsonContainsLocale|whereTranslationLike" app resources tests database
```

Neither finds the code in step 4. For that, search for each translated attribute by name (`->title`) and read each use.

## 3. Models

```php
// Before
use HasTranslations;

public array $translatable = ['title', 'intro'];

// After
use BlackpigCreatif\Truchement\Casts\AsLocalised;

protected function casts(): array
{
    return [
        'title' => AsLocalised::class,
        'intro' => AsLocalised::class,
    ];
}
```

Remove any `array` or `json` cast on the same attribute.

| spatie | Truchement |
|---|---|
| `getTranslation('title', 'fr')` | `title->in('fr')` |
| `getTranslation('title', 'fr', false)` | `title->in('fr', fallback: false)` |
| `getTranslations('title')` | `title->all()` |
| `hasTranslation('title', 'fr')` | `title->has('fr')` |
| `getTranslatedLocales('title')` | `array_keys($model->title->all())` |
| `setTranslation('title', 'fr', $text)` | `title = ['fr' => $text]` |
| `setTranslations('title', [...])` | `title = [...]` (merges with what is stored) |
| `setTranslations('title', [])`, `forgetTranslations('title')` | `title = Localised::make([])` (assigning `[]` changes nothing) |
| `replaceTranslations('title', [...])` | `title = Localised::make([...])` |
| `forgetTranslation('title', 'fr')` | `title = ['fr' => null]` |
| `whereLocale('title', 'fr')` | `whereNotNull('title->fr')` |

`where('title->fr', $value)` and `Rule::unique('pages', 'slug->fr')` work as before.

## 4. Check every place a translated attribute is read

Printing it still works: `{{ $page->title }}`, `"{$page->title}"` and `Str::slug($page->title)` give the current language. These change, most of them without an error:

| Code | What happens now | Use instead |
|---|---|---|
| `if ($page->title)` | Always true, even with nothing stored | `if (filled($page->title))` |
| `empty($page->title)`, `isset($page->title)` | Never empty, always set | `blank()`, `filled()` |
| `$page->title ?? 'Untitled'` | Never uses the default | `$page->title->in() ?? 'Untitled'` |
| `$page->title ?: 'Untitled'` | Never uses the default | `$page->title->in() ?: 'Untitled'` |
| `$page->title === 'Home'`, `match ($page->title)`, `in_array($page->title, $list, true)` | Never matches | `$page->title->in()` |
| `is_string($page->title)` | False | `$page->title->in()` |
| `[$page->title => $page]` | `TypeError` | `(string) $page->title` |
| Passed to a `string` parameter from a file with `declare(strict_types=1)` | `TypeError` | `(string) $page->title` |
| `Page::pluck('title')` | A collection of objects | `->map(fn ($title) => (string) $title)` |

`@if ($page->title)` in Blade is the first row, and the easiest one to miss.

### JSON and APIs

`$page->toArray()` and `$page->toJson()` return a different shape, which affects API responses, Inertia props and JavaScript that reads a model:

```php
['title' => ['en' => 'Summer', 'fr' => 'Été']];          // spatie
['title' => ['_t' => ['en' => 'Summer', 'fr' => 'Été']]]; // Truchement
```

Choose the output yourself, for example in an API resource: `$this->title->all()` for every language, or `(string) $this->title` for the current one. Encoding the attribute by itself (`json_encode(['title' => $page->title])`) gives the current language, as before.

### Fallback

When the current language is empty, Truchement returns the default language, then any other language that has text. spatie stops at its fallback locale, so text can now appear where there was none. Where a language must stand on its own, such as emails, legal text or a "missing translation" check, pass `fallback: false`. To turn it off everywhere, set `'fallback' => false` in the config.

Blank values are never stored, and an empty rich text editor (`<p></p>`) counts as blank.

## 5. Filament resources

```php
// Before
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class PageResource extends Resource
{
    use Translatable;
}

// After: no trait. Call ->localised() on each translated field instead.
TextInput::make('title')->required()->localised(),
RichEditor::make('intro')->localised(),
```

- Remove the lara-zeus `Translatable` trait from the resource, its pages and its relation managers.
- Replace `LocaleSwitcher::make()` with `PageLocaleSwitcher::make()` in `getHeaderActions()`. It switches every field on the page.
- A required field is required in the default language only. Pass `required: 'all'` or a list of locales for more.
- Table columns: `TextColumn::make('title')->localised(searchable: true, sortable: true)`. Don't chain `->searchable()` or `->sortable()` after it.
- Remove `SpatieTranslatablePlugin` from a panel once nothing in it uses lara-zeus. **Check your other packages first.** If one of them registered the plugin for you, or still needs it, register it in the panel yourself.
- `Select`, `TagsInput`, `KeyValue`, `CheckboxList` and `FileUpload` can't be localised.

### Edit pages that open a record that isn't saved yet

If an edit page uses `firstOrNew()`, its first save is **silently lost** once the lara-zeus trait is gone. The trait called `save()`. Filament calls `update()`, which does nothing on a new model. Add this to the page:

```php
protected function handleRecordUpdate(Model $record, array $data): Model
{
    $record->fill($data)->save();

    return $record;
}
```

## 6. Queries

Replace hand-written JSON search and sort with `whereLocalisedLike('title', $term)` and `orderByLocalised('title')`. They ignore case and accents on MySQL and MariaDB, and use the same fallback as reading.

## 7. Repeaters and builders

spatie translates a whole column, so a translated repeater is stored as one list per language:

```json
{"en": [{"text": "Hello"}], "fr": [{"text": "Bonjour"}]}
```

Truchement translates each value inside one list, and the column uses `AsLocalised::structure()`:

```json
[{"text": {"_t": {"en": "Hello", "fr": "Bonjour"}}}]
```

**This does need a data migration, and you have to write it for your app.** The lists can differ in length or order between languages, so decide how items match up. Back up the table first.

## 8. Tests

- Fill `data.title._t.fr` instead of setting `activeLocale` and then `data.title`.
- Validation errors have the same path: `assertHasFormErrors(['title._t.en' => 'required'])`.
- Factories can keep `'title' => ['en' => '...', 'fr' => '...']`.

Before you deploy, open each edit page, save it in two languages and reopen it. Then check the public pages in a language that has missing text.

## 9. Remove the old packages

When the searches in step 2 find nothing:

```bash
composer why spatie/laravel-translatable
composer remove lara-zeus/spatie-translatable spatie/laravel-translatable
```

If `composer why` lists another package, that package still needs it. It stays installed, which does no harm.
