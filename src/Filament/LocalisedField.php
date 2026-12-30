<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Locales;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Contracts\HasAffixes;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Illuminate\Support\Js;
use InvalidArgumentException;
use ReflectionClass;

final class LocalisedField
{
    // Array-state or option-based fields have no sensible per-locale meaning in v1.
    private const array UNSUPPORTED = [Select::class, CheckboxList::class, TagsInput::class, KeyValue::class, FileUpload::class];

    // Properties behind the layout, visibility and dehydration methods, which belong to the field as
    // a whole. Left on the clones, a column span is lost and $get resolves inside the locale map.
    private const array WRAPPER_PROPERTIES = [
        'columnSpan', 'columnStart', 'columnOrder', 'canGrow', 'maxWidth', 'isLiberatedFromContainerGrid',
        'isHidden', 'isVisible', 'hiddenJs', 'visibleJs', 'isDehydrated', 'isDehydratedWhenHidden',
    ];

    /**
     * @param  'default'|'all'|list<string>|false  $required  which locales a required field requires
     * @param  list<string>  $except  container mode only: child field names to leave untranslated
     */
    public static function wrap(Field $field, string | array | false $required = 'default', array $except = []): Component
    {
        if ($field instanceof Repeater || $field instanceof Builder) {
            return self::localiseContainer($field, $required, $except);
        }

        foreach (self::UNSUPPORTED as $class) {
            if ($field instanceof $class) {
                throw new InvalidArgumentException('->localised() does not support ' . class_basename($class) . " fields yet [{$field->getName()}].");
            }
        }

        return self::switcher($field, $required);
    }

    /** @param 'default'|'all'|list<string>|false $required */
    public static function isRequiredIn(string $code, string | array | false $required): bool
    {
        return match (true) {
            $required === false => false,
            $required === 'all' => true,
            $required === 'default' => $code === Locales::default(),
            default => in_array($code, $required, true),
        };
    }

    /**
     * afterLabel() replaces rather than appends, so existing content (an array, a single
     * component or a closure) is composed with what we add.
     *
     * @param  array<Component|Action|ActionGroup>  $append
     */
    public static function compose(mixed $existing, array $append): array | Closure
    {
        if ($existing instanceof Closure) {
            return fn (Field $component): array => [...self::toList($component->evaluate($existing)), ...$append];
        }

        return [...self::toList($existing), ...$append];
    }

    /** @param 'default'|'all'|list<string>|false $required */
    private static function switcher(Field $field, string | array | false $required): LocalisedSwitcher
    {
        $name = $field->getName();
        $usesAffix = $field instanceof HasAffixes && method_exists($field, 'suffixAction') && config('truchement.affix', true);
        $clones = self::clones($field, $required);
        $menu = fn (string $code): array => [LocaleActions::menu($name, $code)];
        $existingAfterLabel = self::rawProperty($field, 'childComponents')[Field::AFTER_LABEL_SCHEMA_KEY] ?? null;
        $groups = [];

        foreach ($clones as $code => $clone) {
            if ($usesAffix && method_exists($clone, 'suffixAction')) {
                $clone->suffixAction(LocaleActions::cycle($name, $code), self::rawProperty($clone, 'isSuffixInline'));
            } else {
                $clone->afterLabel(self::compose($existingAfterLabel, $menu($code)));
            }

            $groups[] = Group::make([$clone])->extraAttributes([
                'x-show' => 'locale === ' . Js::from($code),
                'x-on:expand' => Alpine::setFieldLocale($code),
                'x-on:invalid.capture' => Alpine::setFieldLocale($code),
            ]);
        }

        $switcher = LocalisedSwitcher::make($groups)
            // Hidden clones keep their empty grid cells, so without this each locale further
            // down the stack sits one row gap lower and the input jumps as you switch.
            ->gap(false)
            ->statePath($field->getStatePath(isAbsolute: false))
            ->clones($name, $clones, $required, $usesAffix ? null : $menu)
            ->switcherAttributes([
                'x-data' => Alpine::switcherData(),
                'x-on:' . Alpine::EVENT . '.window' => 'locale = $event.detail.locale',
            ]);

        self::moveToWrapper($field, $clones, $switcher);

        return $switcher;
    }

    /** @param array<string, Field> $clones */
    private static function moveToWrapper(Field $field, array $clones, LocalisedSwitcher $switcher): void
    {
        $defaults = (new ReflectionClass(Component::class))->getDefaultProperties();

        foreach (self::WRAPPER_PROPERTIES as $property) {
            self::setRawProperty($switcher, $property, self::rawProperty($field, $property));

            foreach ($clones as $clone) {
                self::setRawProperty($clone, $property, $defaults[$property]);
            }
        }
    }

    /**
     * @param  'default'|'all'|list<string>|false  $required
     * @return array<string, Field>
     */
    private static function clones(Field $field, string | array | false $required): array
    {
        $marker = Locales::marker();

        // Read raw so a closure set before ->localised() reaches the clones unevaluated.
        $isRequired = self::rawProperty($field, 'isRequired');
        $label = $field->hasCustomLabel() ? null : $field->getDefaultLabel();
        $clones = [];

        foreach (Locales::codes() as $code) {
            $clone = $field->getClone()
                ->name("{$marker}.{$code}")
                ->statePath("{$marker}.{$code}")
                ->required(self::isRequiredIn($code, $required) ? $isRequired : false);

            if ($label !== null) {
                $clone->label($label);
            }

            if (self::rawProperty($field, 'validationAttribute') === null) {
                $clone->validationAttribute(fn (Field $component): string => strip_tags((string) $component->getLabel()) . ' (' . strtoupper($code) . ')');
            }

            $clones[$code] = $clone;
        }

        return $clones;
    }

    /**
     * @param  'default'|'all'|list<string>|false  $required
     * @param  list<string>  $except
     */
    private static function localiseContainer(Repeater | Builder $container, string | array | false $required, array $except): Repeater | Builder
    {
        if ($container instanceof Builder) {
            foreach ($container->getDefaultChildComponents() as $block) {
                if (! $block instanceof Block) {
                    continue;
                }

                $block->schema(self::localiseChildren($block->getDefaultChildComponents(), $required, $except));
            }

            return $container;
        }

        if (! $container->hasChildSchemaConfiguration('default')) {
            throw new InvalidArgumentException("Call ->localised() after ->schema() on repeater [{$container->getName()}].");
        }

        return $container->schema(self::localiseChildren($container->getDefaultChildComponents(), $required, $except));
    }

    /**
     * @param  array<array-key, mixed>  $components
     * @param  'default'|'all'|list<string>|false  $required
     * @param  list<string>  $except
     * @return array<array-key, mixed>
     */
    private static function localiseChildren(array $components, string | array | false $required, array $except): array
    {
        return array_map(fn (mixed $component): mixed => match (true) {
            $component instanceof LocalisedSwitcher => $component,
            $component instanceof Repeater, $component instanceof Builder => self::localiseContainer($component, $required, $except),
            $component instanceof Field => self::isEligible($component, $except) ? self::switcher($component, $required) : $component,
            $component instanceof Component && $component->hasChildSchemaConfiguration('default') => $component->schema(self::localiseChildren($component->getDefaultChildComponents(), $required, $except)),
            default => $component,
        }, $components);
    }

    /** @param list<string> $except */
    private static function isEligible(Field $field, array $except): bool
    {
        if (in_array($field->getName(), $except, true)) {
            return false;
        }

        return match (true) {
            $field instanceof TextInput => ! $field->isNumeric() && in_array($field->getType(), ['text', 'search'], true),
            $field instanceof Textarea, $field instanceof RichEditor, $field instanceof MarkdownEditor => true,
            default => false,
        };
    }

    private static function rawProperty(object $object, string $property): mixed
    {
        return (fn (): mixed => $this->{$property})->call($object);
    }

    private static function setRawProperty(object $object, string $property, mixed $value): void
    {
        (fn (): mixed => $this->{$property} = $value)->call($object);
    }

    /** @return array<array-key, mixed> */
    private static function toList(mixed $components): array
    {
        return match (true) {
            $components === null => [],
            is_array($components) => $components,
            default => [$components],
        };
    }
}
