<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;

/**
 * Copies a page as a draft and opens the copy in the visual editor, so editors start from a
 * finished page instead of an empty one. What "copy" and "draft" mean for the model is up to
 * PageBuilderModel::replicateForPageBuilder().
 */
class DuplicatePageAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'duplicatePage';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('page-builder::actions.duplicate_page_action.duplicate'))
            ->icon('heroicon-o-document-duplicate')
            ->modalHeading(__('page-builder::actions.duplicate_page_action.duplicate_this_page'))
            ->modalDescription(__('page-builder::actions.duplicate_page_action.you_get_a_copy_to'))
            ->modalSubmitActionLabel(__('page-builder::actions.duplicate_page_action.duplicate'))
            ->requiresConfirmation()
            ->authorize(fn ($livewire): bool => ! method_exists($livewire, 'getResource') || $livewire::getResource()::canCreate())
            ->action(function (Model $record, $livewire) {
                /** @var Model&PageBuilderModel $record */
                $copy = $record->replicateForPageBuilder();
                $copy->save();

                Notification::make()->title(__('page-builder::actions.duplicate_page_action.page_duplicated'))->body(__('page-builder::actions.duplicate_page_action.this_is_the_copy_it'))->success()->send();

                return redirect($livewire::getResource()::getUrl('content', ['record' => $copy]));
            });
    }
}
