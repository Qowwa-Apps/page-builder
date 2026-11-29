<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Resources\PageResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Qowwa\PageBuilder\Filament\Resources\PageResource;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('content', ['record' => $this->record]);
    }
}
