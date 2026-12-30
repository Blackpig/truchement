<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Livewire;

use BlackpigCreatif\Truchement\Tests\Fixtures\Blocks\ForwardingBlock;
use BlackpigCreatif\Truchement\Tests\Fixtures\Blocks\HeroBlock;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

/** Stand-in for Atelier's BlockFormModal: a form with no record and no cast. */
class BlockModal extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** @var array<string, class-string> */
    public const array BLOCKS = [
        'hero' => HeroBlock::class,
        'forwarding' => ForwardingBlock::class,
    ];

    public ?string $block = null;

    public array $blockData = [];

    public function open(string $block, array $data = []): void
    {
        $this->block = $block;
        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        $class = self::BLOCKS[$this->block] ?? null;

        return $schema->components($class === null ? [] : $class::schema())->statePath('blockData');
    }

    public function save(): void
    {
        $this->dispatch('block-saved', data: $this->form->getState());
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <x-truchement::locale-switcher />
                {{ $this->form }}
                <x-filament-actions::modals />
            </div>
        BLADE;
    }
}
