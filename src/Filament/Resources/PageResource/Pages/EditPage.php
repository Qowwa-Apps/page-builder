<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Resources\PageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Qowwa\PageBuilder\Filament\Actions\DuplicatePageAction;
use Qowwa\PageBuilder\Filament\Resources\PageResource;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editContent')->label(__('page-builder::resource.edit_content'))->icon('heroicon-o-pencil-square')
                ->url(fn () => PageResource::getUrl('content', ['record' => $this->record])),
            DuplicatePageAction::make(),
            DeleteAction::make(),
        ];
    }
}
