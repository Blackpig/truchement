<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages;

use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\CreatePage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\EditPage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages\ListPages;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->required()->maxLength(120)->localised(),
            TextInput::make('slug')->localised(required: false)->live(debounce: 300),

            Repeater::make('items')->defaultItems(0)->schema([
                TextInput::make('image'),
                TextInput::make('caption')->required()->localised(),
                Repeater::make('ctas')->defaultItems(0)->schema([
                    TextInput::make('url'),
                    TextInput::make('label')->localised(),
                ]),
            ]),

            Builder::make('content')->blocks([
                Block::make('text')->schema([
                    TextInput::make('heading')->localised(),
                    RichEditor::make('body')->localised(),
                ]),
                Block::make('faq')->schema([
                    Repeater::make('pairs')->defaultItems(0)->schema([
                        TextInput::make('question')->localised(),
                        Textarea::make('answer')->localised(),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id'),
            TextColumn::make('title')->localised(searchable: true, sortable: true),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
