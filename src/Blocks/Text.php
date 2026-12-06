<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Qowwa\PageBuilder\Support\Palette;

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
        $editor = RichEditor::make('content')->label(__('page-builder::blocks.text.text'))->required();
        $buttons = ['bold', 'italic', 'underline', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'];

        // Text colour needs a Filament release that ships it; older ones just don't offer the button.
        // @phpstan-ignore function.alreadyNarrowedType (true on current Filament, not on early 4.x)
        if (method_exists($editor, 'textColors') && class_exists(TextColor::class)) {
            $colors = [];
            foreach (Palette::theme()->palette() as $key => $entry) {
                $colors[Palette::key($key)] = TextColor::make($entry['label'], $entry['swatch']);
            }
            $editor->textColors($colors);
            array_splice($buttons, 3, 0, ['textColor']);
        }

        return [$editor->toolbarButtons($buttons)];
    }

    public static function defaults(): array
    {
        return ['content' => '<p>Write something worth reading.</p>'];
    }
}
