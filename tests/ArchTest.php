<?php

use Qowwa\PageBuilder\Blocks\Block;

arch()->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

arch()->expect('Qowwa\PageBuilder')->toUseStrictTypes();

arch()->expect('Qowwa\PageBuilder\Blocks')
    ->toExtend(Block::class)
    ->ignoring([Block::class, 'Qowwa\PageBuilder\Blocks\Concerns']);
