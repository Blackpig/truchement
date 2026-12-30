# Truchement: Planning

**Package:** `blackpig-creatif/truchement`
**Namespace:** `BlackpigCreatif\Truchement\`
**One-liner:** Translatable fields for Filament v5, at any depth, without spatie.
**Status:** v1 features built. Kept as the design record. The design was proven in a private spike (38 tests against MySQL plus browser checks).

*Truchement* (archaic French): an interpreter, a go-between.

---

## Instructions for Claude Code

Read this whole document before doing anything. Then:

1. The v1 features are built, so read the code and its tests as well as this design record. References to "the spike" are to the private prototype the design came from.
2. The decisions in **Locked decisions** were made with Stuart after the spike. Don't reopen them. If something you find contradicts one, stop and say so rather than working around it.
3. Work in plan mode first and agree the phase breakdown before writing code.
4. Verify Filament APIs against the installed vendor source (`vendor/filament/`) or Boost `search-docs`. The spike found several places where docs and intuition were wrong (see **Filament facts learned in the spike**).
5. Tests run against **MySQL**, not SQLite. JSON behaviour differs between them and Forge runs MySQL. A second CI job on SQLite is fine for the parts that aren't query-related.
6. BPC rules apply: PHP 8.4, explicit return types, UPPERCASE enum keys, no docblocks that restate types, comments only for *why*, Pint, Pest.
7. No documentation file in this package may use em or en dashes as punctuation.

---

## Problem

BPC packages handle translatable content four different ways:

- Atelier: EAV rows per locale, with a home-made field macro.
- Epitre and Sceau: lara-zeus page switcher.
- Confessionnal: spatie on the models, but the admin edits only the current locale.
- Magistere and ChambreNoir: home-made, and both destroy other locales on save.

On top of that there are three locale config shapes in client apps, five fallback rules, and no tests.

The root problem: spatie and lara-zeus translate a **whole attribute** per locale (`{"en": [...items], "fr": [...items]}`). That cannot represent nested content where some fields are translated and others aren't. Atelier went to EAV to escape it.

## Solution in one paragraph

Put the locale on the individual value, not the whole structure, and make the data self-describing:

- One structure: `[{"image": "a.jpg", "caption": {"_t": {"en": "Hello", "fr": "Bonjour"}}}]`.
- Flat columns keep spatie's shape (`{"en": "...", "fr": "..."}`), so existing data needs no migration.
- The model declares translation **per column only**, never per path, so it cannot drift from the form.
- The form declares it per field with a fluent `->localised()`.
- Reading walks the data and turns marked values into a `Localised` value object that prints in the current locale with fallback.

---

## Locked decisions (Stuart, 2026-12-05)

| Decision | Detail |
|---|---|
| No spatie, no lara-zeus | Truchement owns models (casts) and UI. Flat data stays byte-compatible with spatie both ways, so client apps can keep spatie on their own models. |
| Self-describing nested data | Marker key `_t` (configurable). The model declares columns, not paths. |
| UI: per-field switcher, no tabs | Fields with affixes get a suffix action showing the current locale that cycles on click. Fields without affixes (Textarea, RichEditor, MarkdownEditor) get a dropdown in `afterLabel`. A page header "Editing language" menu switches every field. Tabs were dropped. |
| Fluent API | `->localised()` anywhere in the chain. No static `make()`. Field methods called after it are forwarded to every locale. |
| Container mode | `->localised()` on a Repeater or Builder localises every eligible child recursively. `except:` opts fields out. The eligibility heuristic is accepted as is. |
| Required | Default locale only, by default. `required: 'all'` or a list of locales opts in. |
| Order of work | Truchement first, then Atelier v3 (EAV to JSON, adopting Truchement), then the Sceau rewrite. |

---

## Scope

### In (v1)

- **Locale registry:** `Locales` (all, codes, default, marker, current), normalising the three `app.*` config shapes during migration.
- **`Localised` value object:** `in(?locale, fallback)`, `all()`, `has()`, `merge()`, Stringable, JsonSerializable (current locale), Arrayable (marked shape for forms).
- **Eloquent casts:** `AsLocalised` (flat column) and `AsLocalised::structure()` (structure column), both with `SerializesCastableAttributes`.
- **Filament form integration:**
  - the `->localised()` macro on `Field`
  - the `LocalisedSwitcher` wrapper with method forwarding
  - container mode for Repeater and Builder
  - the page switcher action group
  - the affix and afterLabel placement rules
- **Query helpers (MySQL):**
  - search and sort by locale, case- and accent-insensitive
  - a `Rule::unique` wrapper for a JSON path
  - a `JSON_SEARCH` helper for marked paths
  - table column search and sort closures, e.g. `TextColumn::make('title')->localised()` (shows the current locale, searchable and sortable).
- **Read helpers:** `Localised::make($rawArray)` for unmarked or legacy data, and a Blade directive if it earns its place (decide in planning; `{{ $model->title }}` already works).
- **Lang files:** en and fr for the package's own UI strings ("Editing language", "Switch to %s", "Show every field in %s").
- **Tests:** the spike suite ported, plus everything listed under **Not yet proven**.
- **Docs:** a README and Boost guidelines in `resources/boost/guidelines/`.

### Out (v1)

- Infolist entry macro (v1.1 if needed).
- Translating `Select` option labels, enums or relationships.
- A relationship-backed translation table.
- Automatic machine translation.
- Postgres and SQLite query helpers (MySQL only, documented).
- Migrating client packages. Each package adopts Truchement in its own PR; see **Adoption**.

---

## Architecture

```
src/
  TruchementServiceProvider.php     config, translations, macros (only when Filament is present)
  Locales.php                       registry
  Localised.php                     value object
  Casts/AsLocalised.php             flat column
  Casts/AsLocalisedStructure.php    structure column
  Support/Json.php                  decode/encode (JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
  Support/Blank.php                 blank detection incl. empty rich text
  Query/...                         search/sort/unique/json-search helpers
  Filament/LocalisedField.php       builds the switcher, container mode, placement
  Filament/LocalisedSwitcher.php    Group subclass: forwarding + state handling
  Filament/Concerns/HandlesLocalisedState.php
  Filament/PageLocaleSwitcher.php   header action group
  Filament/Tables/...               TextColumn macro
```

The core (`Locales`, `Localised`, casts, query helpers) must not import Filament. Filament integration registers only when `class_exists(Filament\FilamentServiceProvider::class)`. That keeps the door open for non-Filament consumers. See open question 1 about whether to require Filament anyway.

### Data shapes

| Column kind | Stored | Model cast |
|---|---|---|
| Flat | `{"en": "Summer", "fr": "Été"}` | `AsLocalised::class` |
| Structure | `[{"image": "a.jpg", "caption": {"_t": {"en": "Hello", "fr": "Bonjour"}}}]` | `AsLocalised::structure()` |

- Writes always use `JSON_UNESCAPED_UNICODE`. The spike showed escaped accents break `LIKE` on LONGTEXT columns.
- Blank values (`null`, `''`, `<p></p>`, whitespace or NBSP-only rich text) are never stored. Emptying an input removes that locale.
- Flat-column writes **merge** with the existing value. A locale not in the payload is preserved; a string assignment writes the current locale only, as spatie does.

### Form behaviour (proven in the spike)

**Cloning:** each `->localised()` field is cloned per configured locale into the state path `{name}._t.{code}`, inside a `LocalisedSwitcher` (a Group). Only the active clone is shown: Alpine `x-show`, with the wrapper's grid gap removed.

**Overrides on the wrapper** (`HandlesLocalisedState`):

- **`hydrateState()`:** normalises legacy plain values and bare maps into the marked shape *before* children hydrate. RichEditor's state cast otherwise processes `null`.
- **`getStateToDehydrate()`:** carries locales that aren't configured through dehydration. Filament only dehydrates rendered child paths, so they would otherwise be dropped. This was invisible on resources because the cast merged from the DB, and visible in Atelier's modal.

**Hidden-locale errors:**

- Server-side errors flip the field via Filament's `expand` event.
- Browser `required` errors flip it via `invalid` capture.

**Method forwarding:**

- Unknown methods go through `__call` to every clone.
- `required()` and `default()` go to the default locale only.
- Methods that exist on both Group and Field (`live`, `afterStateUpdated`, `disabled`, `formatStateUsing`, `debounce`, `lazy`, `reactive`, `afterStateUpdatedJs`, `inlineLabel`, `partiallyRenderAfterStateUpdated`, `skipRenderAfterStateUpdated`) are overridden explicitly. PHP never routes them through `__call`.
- Layout methods (`columnSpan*`, `hidden`, `visible`, `extraAttributes`) stay on the wrapper.

**Placement:**

- Affix fields (`Filament\Forms\Components\Contracts\HasAffixes`) get `suffixAction()`. Affix slots take single Actions only, and an ActionGroup fatals, hence the cycling.
- Everything else gets `afterLabel()`.
- `suffixActions()` appends, so developer actions survive.
- `afterLabel()` replaces, so existing content (array, component or closure) is read back and composed with the menu, before and after `->localised()`.

**Container mode:**

- Rewrites the Repeater's default child components, or each Builder block's, recursively through nested repeaters, builders and layout components. Returns the container itself, so there is no wrapper.
- Throws if called before `->schema()`.
- Eligible: TextInput of type text or search (not numeric), Textarea, RichEditor, MarkdownEditor.

### Filament facts learned in the spike

- Children hydrate before the parent's `afterStateHydrated` hook.
- MySQL `json_unquote(json_extract(...))` returns `utf8mb4_bin`, so `where('col->fr', 'like', ...)` is case-sensitive. Add `collate utf8mb4_unicode_ci`.
- MySQL JSON re-sorts object keys, so never rely on storage order for fallback.
- An empty RichEditor dehydrates to `<p></p>`.
- `Builder::getBlocks()` needs a container. At definition time, use `getDefaultChildComponents()`.
- Component `__call` signature is `__call(string $method, array $parameters): mixed`.
- `Repeater::fake()` / `Builder::fake()` give integer item keys in tests.
- Filament Tabs reveal themselves on the `expand` event dispatched from the first `[data-validation-error]` upwards.

---

## API sketch

```php
// Model
protected function casts(): array
{
    return [
        'title' => AsLocalised::class,
        'blocks' => AsLocalised::structure(),
    ];
}

$page->title;                       // Localised; {{ }} prints current locale with fallback
$page->title->in('fr');             // or ->in('fr', fallback: false)
$page->title->all();                // ['en' => ..., 'fr' => ...]
$page->title = 'Été';               // writes the current locale only
$page->title = ['fr' => 'Été'];     // merges

// Form
TextInput::make('title')->localised()->required()->maxLength(120);
RichEditor::make('body')->localised(required: 'all');
Repeater::make('slides')->schema([...])->localised(except: ['src']);
Builder::make('content')->blocks([...])->localised();

// Page header
protected function getHeaderActions(): array
{
    return [PageLocaleSwitcher::make()];
}

// Table
TextColumn::make('title')->localised()->searchable()->sortable();

// Query
Page::query()->whereLocalisedLike('title', 'ete');          // current locale, ci/ai
Page::query()->orderByLocalised('title', 'desc');
Rule::unique('pages', 'slug->fr')                           // works as is; maybe wrap as LocalisedRule::unique()
```

Names are provisional. Settle them in plan mode: `Localised` vs `Translated`, and the query method names. Stay consistent with the British spelling used in BPC.

---

## Config (`config/truchement.php`)

```php
return [
    'locales' => ['en' => 'English', 'fr' => 'Français'],   // single source of truth
    'default' => null,                                       // null = app.fallback_locale
    'marker' => '_t',
    'fallback' => true,                                      // read-side fallback on by default
    'affix' => true,                                         // false = always use the afterLabel menu
];
```

During migration, `Locales::all()` falls back to `app.locales` (code => label), then `app.available_locales` (either shape), then `[app.locale]`, with a deprecation log. That covers apps configured in any of those shapes.

---

## Not yet proven (do these in planning or early phases)

1. **`required` set before `->localised()`** is read eagerly, so a closure is evaluated once. Capture the raw closure (bound-closure read of the protected property, as done for `afterLabel`) and forward it.
2. **An arch test diffing Field and Group public methods,** failing when Filament adds a shared method that isn't explicitly overridden or listed as a layout method.
3. **Live filled indicators.** The affix colour and the menu ticks are computed at render, so they're stale until the next request. Try Alpine bindings on `$wire.get(path)` so they react as you type.
4. **Blank detection by regex** instead of a byte-charlist `trim`.
5. **Performance:** 5 locales x 30 repeater items x 4 fields. Measure the Livewire payload and render time; the spike only ran 3 locales.
6. **Fields with custom `statePath()`, `->relationship()` groups, and `KeyValue`/`TagsInput` used explicitly with `->localised()`.**
7. **Accessibility:**
   - `aria-label` on the affix ("Language: English, switch to Français")
   - keyboard operation of the menu
   - screen readers must not see hidden clones (`x-show` hides them, but verify)
8. **Livewire morph:** switching a locale, then a server round trip (validation, `live()` field). The visible locale must survive morphing. The spike verified validation; verify `live()` too.
9. **Locale switcher state across repeater add/clone.** A newly added item should open in the page's current editing locale, not the default.
10. **Cast edge cases:**
    - a structure column set to a string
    - nested `Localised` objects assigned directly
    - `null` columns
    - `replicate()`
    - `toArray()` output (decide: marked shape or current locale; the spike uses marked for forms and current locale for JSON)

---

## Adoption (separate PRs, after v1 is tagged)

| Package | Change | Data migration |
|---|---|---|
| Magistère | Replace `HasTranslatableFields` with `AsLocalised` casts and `->localised()` | None (shape already compatible) |
| ChambreNoir | Replace hardcoded `title_en`/`title_fr` with `->localised()`; drop spatie | None |
| Confessionnal | Swap spatie for casts; admin gains locale editing | None |
| Épître | Drop lara-zeus and spatie | None |
| Atelier v3 | EAV to a JSON `data` column with marked values, `->localised()` replaces its macro | `atelier:migrate-to-json` command |
| Sceau v3 | Built on Truchement from the start | Part of the rewrite |

Client apps keep spatie on their own models until they choose to switch. The flat shape is identical, so a model can switch from `HasTranslations` to `AsLocalised` with no data change.

---

## Phases (proposal, agree in plan mode)

1. **Core:** `Locales`, `Localised`, casts, JSON and blank support, with unit and MySQL tests. No Filament.
2. **Form field:** the macro, switcher, state handling, forwarding, placement, with the spike's form and modal tests. Include not-proven items 1, 2, 4 and 7.
3. **Container mode and page switcher,** with not-proven items 8 and 9.
4. **Query helpers and table column** on MySQL.
5. **Polish:** live indicators (item 3), performance (item 5), lang files, README, Boost guidelines.
6. **Release v1.0.0** via `/bpc-package-release`.

---

## Open questions

1. **Require Filament, or make it optional?** Every current consumer is Filament. Optional costs little now (one `class_exists` guard), and the core stays Filament-free either way. My recommendation: require `filament/filament: ^5.0` for v1 and keep the namespaces separate.
2. **Marker key:** `_t` or something less likely to collide, e.g. `@t`? It appears in raw SQL paths (`$[*].caption._t.fr`), so shorter is nicer.
3. **Can a field with `->localised()` be used outside a form** (infolists, table columns) with the same macro name, or do those need their own names?
4. **Should the page switcher remember the editing locale** across page loads (session or localStorage)?
5. **A `truchement:audit` command** that scans a model's structure columns and reports unmarked values that look like locale maps (`{"en": ..., "fr": ...}`), to help migrations?
