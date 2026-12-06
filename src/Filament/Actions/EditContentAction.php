<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Header/row action that opens the visual editor for a record. For a host resource that registered an
 * EditContent subclass under the `content` page key.
 */
class EditContentAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'editContent';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('page-builder::actions.edit_content_action.edit_with_builder'))
            ->icon('heroicon-o-pencil-square')
            ->url(fn (Model $record, $livewire): string => $livewire::getResource()::getUrl('content', ['record' => $record]));
    }
}
