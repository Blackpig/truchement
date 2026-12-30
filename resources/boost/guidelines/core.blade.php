## Truchement

Translatable fields for Filament v5 at any depth. Replaces spatie/laravel-translatable and lara-zeus for the models that use it.

### Storage and casts

- Flat columns use `AsLocalised::class` and store `{"en": "...", "fr": "..."}` (the spatie shape).
- Columns holding repeater or builder data use `AsLocalised::structure()`. Translated values inside are marked: `{"_t": {"en": "..."}}`.
- Read with `$model->title->in()`, `->in('fr', fallback: false)` or `->all()`. Never `getTranslation()`.
- Assigning a string writes the current locale only. Assigning an array merges, and a blank value removes that locale.
- Do not combine spatie `HasTranslations` with Truchement on the same attribute. Truchement throws.

### Forms

- Call `->localised()` on the field: `TextInput::make('title')->required()->localised()`. Required applies to the default locale unless `required: false` or `required: ['en', 'fr']` is passed.
- Supported fields: TextInput (text and search), Textarea, RichEditor, MarkdownEditor. Select, CheckboxList, TagsInput, KeyValue and FileUpload throw.
- On a Repeater or Builder, call `->localised(except: [...])` after `->schema()` or `->blocks()` to localise every eligible child.
- Inside a localised field, `$get` and `$set` are relative to the locale map. Use `../sibling` for siblings and `../sibling._t.en` for one locale of a localised sibling.
- Layout, visibility and dehydration closures (`visible()`, `hidden()`, `dehydrated()`) apply to the whole field, so `$get('sibling')` works there without `../`.
- Add `PageLocaleSwitcher::make()` to `getHeaderActions()` to switch every field on the page.
- Outside a page header (a modal or slide-over), use `<x-truchement::locale-switcher />` for the same page-wide switch.

### Tables and queries

- `TextColumn::make('title')->localised(searchable: true, sortable: true)`. Do not chain `->searchable()` or `->sortable()` after it; that replaces the JSON-aware query.
- `->whereLocalisedLike('title', $term)` and `->orderByLocalised('title', 'desc')` work on Eloquent and query builders, for MySQL, MariaDB and SQLite.
- Unique validation on one locale: `Rule::unique('pages', 'slug->fr')`.
