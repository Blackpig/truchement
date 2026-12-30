<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\Pages;

use BlackpigCreatif\Truchement\Filament\PageLocaleSwitcher;
use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [PageLocaleSwitcher::make()];
    }
}
