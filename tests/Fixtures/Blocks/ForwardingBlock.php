<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Blocks;

use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

class ForwardingBlock
{
    public static function schema(): array
    {
        return [
            TextInput::make('headline')
                ->localised()
                ->required()
                ->maxLength(10)
                ->placeholder('Headline')
                ->extraAttributes(['data-dev' => 'kept'])
                ->suffixAction(Action::make('dev-suffix')->label('Dev')),

            Textarea::make('intro')
                ->afterLabel(Action::make('dev-after-label')->label('Help'))
                ->localised(),

            TextInput::make('strapline')
                ->required(fn (Get $get): bool => filled($get('../headline._t.en')))
                ->localised(),

            TextInput::make('heading')
                ->label(fn (): string => 'Dynamic label')
                ->statePath('custom_heading')
                ->localised(),

            TextInput::make('locked')
                ->localised()
                ->disabled(),

            TextInput::make('byline')
                ->visible(fn (Get $get): bool => filled($get('headline._t.fr')))
                ->localised(),

            TextInput::make('scratch')
                ->dehydrated(false)
                ->localised(),

            Repeater::make('slides')->defaultItems(0)->schema([
                TextInput::make('src'),
                TextInput::make('credit')->visible(fn (Get $get): bool => $get('src') === 'credited.jpg'),
                TextInput::make('alt')->required(),
                TextInput::make('order')->numeric(),
                TextInput::make('email')->email(),
                Select::make('align')->options(['l' => 'Left', 'r' => 'Right']),
                Toggle::make('dark'),
                RichEditor::make('caption'),
                Repeater::make('links')->defaultItems(0)->schema([
                    TextInput::make('href')->url(),
                    TextInput::make('text'),
                ]),
            ])->localised(except: ['src']),

            Builder::make('sections')->blocks([
                Block::make('quote')->schema([
                    TextInput::make('author'),
                    Textarea::make('quote'),
                ]),
            ])->localised(except: ['author']),
        ];
    }
}
