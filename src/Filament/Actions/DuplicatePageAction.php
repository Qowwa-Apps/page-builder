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

        $this->label('Duplicate')
            ->icon('heroicon-o-document-duplicate')
            ->modalHeading('Duplicate this page?')
            ->modalDescription('You get a copy to edit. It stays a draft until you publish it.')
            ->modalSubmitActionLabel('Duplicate')
            ->requiresConfirmation()
            ->action(function (Model $record, $livewire) {
                /** @var Model&PageBuilderModel $record */
                $copy = $record->replicateForPageBuilder();
                $copy->save();

                Notification::make()->title('Page duplicated')->body('This is the copy. It is not public yet.')->success()->send();

                return redirect($livewire::getResource()::getUrl('content', ['record' => $copy]));
            });
    }
}
