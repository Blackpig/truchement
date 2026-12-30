<?php

namespace BlackpigCreatif\Truchement\Filament;

use BlackpigCreatif\Truchement\Filament\Concerns\HandlesLocalisedState;
use BlackpigCreatif\Truchement\Locales;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Group;
use LogicException;

/**
 * Holds one clone of the field per locale and shows one at a time. Field methods called on it
 * are forwarded to every clone, so ->localised() can sit anywhere in the chain.
 */
final class LocalisedSwitcher extends Group
{
    use HandlesLocalisedState;

    // Methods Field and Group share. PHP never routes them through __call, so each one is
    // classified here, and FieldGroupDriftTest fails when Filament adds a shared method.
    public const array FORWARDED_METHODS = [
        'action', 'afterStateHydrated', 'afterStateUpdated', 'afterStateUpdatedJs', 'beforeStateDehydrated',
        'debounce', 'default', 'dehydrateStateUsing', 'disabled', 'disabledOn', 'distinctList', 'extraAttributes',
        'fieldWrapperView', 'formatStateUsing', 'inlineLabel', 'lazy', 'live', 'mutateDehydratedStateUsing',
        'mutateStateForValidationUsing', 'partiallyRenderAfterStateUpdated', 'partiallyRenderComponentsAfterStateUpdated',
        'reactive', 'registerActions', 'skipRenderAfterStateUpdated', 'stateBindingModifiers', 'stateCast',
        'validatedWhenNotDehydrated', 'view', 'viewData',
    ];

    public const array WRAPPER_METHODS = [
        'actionSchemaModel', 'afterCloned', 'castStateAfterLoadingFromRelationships', 'childComponents', 'columnOrder',
        'columnSpan', 'columnSpanFull', 'columnStart', 'columns', 'components', 'constantState', 'container',
        'defaultView', 'dehydrated', 'dehydratedWhenHidden', 'dense', 'entryWrapperView', 'fillStateWithNull', 'gap',
        'gridContainer', 'grow', 'hidden', 'hiddenJs', 'hiddenOn', 'hiddenWhenAllChildComponentsHidden', 'id', 'key',
        'liberatedFromContainerGrid', 'maxWidth', 'meta', 'model', 'moveRelationshipSavingToKeys', 'mutateDehydratedState', 'mutateStateForValidation', 'mutatesDehydratedState',
        'mutatesStateForValidation', 'partiallyRender', 'poll', 'rawState', 'saveRelationshipsBeforeChildren',
        'saveRelationshipsBeforeChildrenUsing', 'saveRelationshipsUsing', 'saveRelationshipsWhenDisabled',
        'saveRelationshipsWhenHidden', 'saved', 'schema', 'separator', 'skipRender', 'state', 'statePath', 'tap',
        'unless', 'visible', 'visibleJs', 'visibleOn', 'when', 'whenFalsy', 'whenTruthy',
    ];

    // Field-only methods that would break the per-locale clones if forwarded.
    private const array REJECTED_METHODS = ['name', 'localised'];

    private string $fieldName;

    /** @var array<string, Field> */
    private array $clones = [];

    /** @var 'default'|'all'|list<string>|false */
    private string | array | false $requiredIn = 'default';

    private ?Closure $afterLabelMenu = null;

    /**
     * @param  array<string, Field>  $clones  locale code => clone
     * @param  'default'|'all'|list<string>|false  $requiredIn
     */
    public function clones(string $fieldName, array $clones, string | array | false $requiredIn, ?Closure $afterLabelMenu): static
    {
        $this->fieldName = $fieldName;
        $this->clones = $clones;
        $this->requiredIn = $requiredIn;
        $this->afterLabelMenu = $afterLabelMenu;

        return $this;
    }

    /** @param array<string, string> $attributes */
    public function switcherAttributes(array $attributes): static
    {
        return parent::extraAttributes($attributes, merge: true);
    }

    /** @return array<string, Field> */
    public function getClones(): array
    {
        return $this->clones;
    }

    public function getName(): string
    {
        return $this->fieldName;
    }

    public function __call(string $method, array $parameters): mixed
    {
        if (in_array($method, self::REJECTED_METHODS, true)) {
            throw new LogicException("->{$method}() cannot be called on [{$this->fieldName}] after ->localised(). Call it before.");
        }

        // Getters answer for the field, so they come from the default locale's clone.
        if (preg_match('/^(get|is|has|can|should)[A-Z]/', $method) === 1) {
            return $this->defaultClone()->{$method}(...$parameters);
        }

        match ($method) {
            'required' => $this->forwardRequired(...$parameters),
            'afterLabel' => $this->forwardAfterLabel($parameters[0] ?? null),
            default => $this->forward($method, $parameters),
        };

        return $this;
    }

    public function action(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function afterStateHydrated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function afterStateUpdated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function afterStateUpdatedJs(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function beforeStateDehydrated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function debounce(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    // A default is content, so it belongs to the default locale only.
    public function default(mixed ...$arguments): static
    {
        $this->defaultClone()->default(...$arguments);

        return $this;
    }

    public function dehydrateStateUsing(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function disabled(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function disabledOn(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function distinctList(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    // The wrapper's own attributes carry the switcher's Alpine state, so the developer's go to the field.
    public function extraAttributes(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function fieldWrapperView(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function formatStateUsing(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function inlineLabel(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function lazy(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function live(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function mutateDehydratedStateUsing(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function mutateStateForValidationUsing(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function partiallyRenderAfterStateUpdated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function partiallyRenderComponentsAfterStateUpdated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function reactive(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function registerActions(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function skipRenderAfterStateUpdated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function stateBindingModifiers(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function stateCast(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function validatedWhenNotDehydrated(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function view(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    public function viewData(mixed ...$arguments): static
    {
        return $this->forward(__FUNCTION__, $arguments);
    }

    /** @param array<array-key, mixed> $parameters */
    private function forward(string $method, array $parameters): static
    {
        foreach ($this->clones as $clone) {
            $clone->{$method}(...$parameters);
        }

        return $this;
    }

    private function forwardRequired(bool | Closure $condition = true): void
    {
        foreach ($this->clones as $code => $clone) {
            $clone->required(LocalisedField::isRequiredIn($code, $this->requiredIn) ? $condition : false);
        }
    }

    private function forwardAfterLabel(mixed $components): void
    {
        foreach ($this->clones as $code => $clone) {
            $clone->afterLabel($this->afterLabelMenu === null ? $components : LocalisedField::compose($components, ($this->afterLabelMenu)($code)));
        }
    }

    private function defaultClone(): Field
    {
        return $this->clones[Locales::default()] ?? reset($this->clones);
    }
}
