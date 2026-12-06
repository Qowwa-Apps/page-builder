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
            Repeater::make('items')->label(__('page-builder::blocks.accordion.questions'))
                ->schema([
                    TextInput::make('question')->label(__('page-builder::blocks.accordion.question'))->required(),
                    Textarea::make('answer')->label(__('page-builder::blocks.accordion.answer'))->rows(3)->required(),
                ])
                ->itemLabel(fn (array $state) => $state['question'] ?? null)
                ->addActionLabel(__('page-builder::blocks.accordion.add_question'))->reorderable()->collapsible()->minItems(1),
            Toggle::make('first_open')->label(__('page-builder::blocks.accordion.show_the_first_answer_open')),
        ];
    }

    public static function defaults(): array
    {
        return ['first_open' => true, 'items' => [
            ['question' => __('page-builder::blocks.accordion.default_question_1'), 'answer' => __('page-builder::blocks.accordion.default_answer_1')],
            ['question' => __('page-builder::blocks.accordion.default_question_2'), 'answer' => __('page-builder::blocks.accordion.default_answer_2')],
        ]];
    }
}
