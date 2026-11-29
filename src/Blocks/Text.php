<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\RichEditor;

final class Text extends Block
{
    public static function name(): string
    {
        return 'text';
    }

    public static function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    public static function category(): string
    {
        return 'Text';
    }

    public static function schema(): array
    {
        return [
            RichEditor::make('content')->label('Text')->required()
                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo']),
        ];
    }

    public static function defaults(): array
    {
        return ['content' => '<p>Write something worth reading.</p>'];
    }
}
