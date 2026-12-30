<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\SpatiePages;

use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\SpatiePages\Pages\EditSpatiePage;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\SpatiePage;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

class SpatiePageResource extends Resource
{
    protected static ?string $model = SpatiePage::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->localised(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditSpatiePage::route('/{record}/edit'),
        ];
    }
}
