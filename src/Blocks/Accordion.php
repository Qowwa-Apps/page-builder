<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

final class Accordion extends Block
{
    public static function name(): string
    {
        return 'accordion';
    }

    public static function label(): string
    {
        return 'FAQ / Accordion';
    }

    public static function icon(): string
    {
        return 'heroicon-o-queue-list';
    }

    public static function category(): string
    {
        return 'Components';
    }

    public static function schema(): array
    {
        return [
            Repeater::make('items')->label('Questions')
                ->schema([
                    TextInput::make('question')->label('Question')->required(),
                    Textarea::make('answer')->label('Answer')->rows(3)->required(),
                ])
                ->itemLabel(fn (array $state) => $state['question'] ?? null)
                ->addActionLabel('Add question')->reorderable()->collapsible()->minItems(1),
            Toggle::make('first_open')->label('Show the first answer open'),
        ];
    }

    public static function defaults(): array
    {
        return ['first_open' => true, 'items' => [
            ['question' => 'How does it work?', 'answer' => 'Click a question to see its answer.'],
            ['question' => 'Can I change this?', 'answer' => 'Yes, open the settings of this block.'],
        ]];
    }
}
