<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;

class HeroBlock
{
    public static function schema(): array
    {
        return [
            TextInput::make('title')->required()->localised(),
            TextInput::make('subtitle')->localised(),
            TextInput::make('background_image'),
            RichEditor::make('body')->localised(),
            Repeater::make('ctas')->defaultItems(0)->schema([
                TextInput::make('url'),
                TextInput::make('label')->localised(),
            ]),
        ];
    }
}
