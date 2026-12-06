<?php

use Qowwa\PageBuilder\Content\Document;

function spans(Document $d, int $row = 0, string $bp = 'md'): array
{
    return array_map(fn ($c) => Document::effectiveSpan($c, $bp), $d->rows[$row]['children']);
}

it('adds columns and keeps the row at 12', function () {
    $d = Document::empty()->addRow(Document::newRow([12]));
    $row = $d->rows[0]['id'];

    $d = $d->addColumn($row)->addColumn($row);
    expect(spans($d))->toBe([4, 4, 4]);

    $d = $d->addColumn($row);
    expect(array_sum(spans($d)))->toBe(12)->and(count(spans($d)))->toBe(4);
});

it('refuses a 13th column', function () {
    $d = Document::empty()->addRow(Document::newRow(array_fill(0, 12, 1)));
    $d->addColumn($d->rows[0]['id']);
})->throws(InvalidArgumentException::class);

it('resizes by moving the boundary with the next column', function () {
    $d = Document::empty()->addRow(Document::newRow([4, 4, 4]));
    $cols = array_column($d->rows[0]['children'], 'id');

    $d = $d->resizeColumn($cols[0], 6);
    expect(spans($d))->toBe([6, 2, 4]);

    $d = $d->resizeColumn($cols[0], 11); // neighbour keeps min 1
    expect(spans($d))->toBe([7, 1, 4]);
});

it('resizes the last column against its previous sibling', function () {
    $d = Document::empty()->addRow(Document::newRow([6, 6]));
    $cols = array_column($d->rows[0]['children'], 'id');

    expect(spans($d->resizeColumn($cols[1], 4)))->toBe([8, 4]);
});

it('resizes per breakpoint without touching others', function () {
    $d = Document::empty()->addRow(Document::newRow([6, 6]));
    $cols = array_column($d->rows[0]['children'], 'id');
    $d = $d->resizeColumn($cols[0], 12 - 1, 'lg');

    expect(spans($d, 0, 'md'))->toBe([6, 6])->and(spans($d, 0, 'lg'))->toBe([11, 1]);
});

it('inserts, updates, moves, duplicates and removes blocks', function () {
    $d = Document::empty()->addRow(Document::newRow([12]));
    $col = $d->rows[0]['children'][0]['id'];
    $a = Document::newBlock('heading', ['text' => 'A']);
    $b = Document::newBlock('heading', ['text' => 'B']);

    $d = $d->insertBlock($col, $a)->insertBlock($col, $b);
    $d = $d->updateProps($a['id'], ['text' => 'A2']);
    expect($d->find($a['id'])['props']['text'])->toBe('A2');

    $d = $d->move($a['id'], 1);
    expect(array_column($d->rows[0]['children'][0]['children'], 'id'))->toBe([$b['id'], $a['id']]);
    expect($d->move($a['id'], 1))->toEqual($d); // edge: no-op

    $d = $d->duplicate($a['id']);
    $ids = array_column($d->rows[0]['children'][0]['children'], 'id');
    expect($ids)->toHaveCount(3)->and(array_unique($ids))->toHaveCount(3);

    $d = $d->remove($b['id']);
    expect($d->has($b['id']))->toBeFalse();
});

it('is immutable and round-trips through arrays', function () {
    $d = Document::empty();
    $d2 = $d->addRow();
    expect($d->isEmpty())->toBeTrue()->and($d2->isEmpty())->toBeFalse()
        ->and(Document::fromArray($d2->toArray())->toArray())->toBe($d2->toArray());
});

it('rejects unknown ids', function () {
    Document::empty()->remove('nope');
})->throws(InvalidArgumentException::class);

function docWithTabs(): array
{
    $tabs = Document::newBlock('tabs', ['align' => 'center'], 1, [Document::newTab('One'), Document::newTab('Two')]);
    $d = Document::empty()->addRow(Document::newRow([12]));
    $col = $d->rows[0]['children'][0]['id'];

    return [$d->insertBlock($col, $tabs), $tabs['id'], array_column($tabs['children'], 'id'), $col];
}

it('holds blocks inside a tab and addresses them by id', function () {
    [$d, , [$one, $two]] = docWithTabs();
    $block = Document::newBlock('heading', ['text' => 'Inside']);
    $d = $d->insertBlock($two, $block);

    expect($d->find($two)['children'][0]['id'])->toBe($block['id'])
        ->and($d->rowIdOf($block['id']))->toBe($d->rows[0]['id'])
        ->and($d->find($one)['children'])->toBe([]);
});

it('refuses tabs inside tabs', function () {
    [$d, , [$one]] = docWithTabs();
    $d->insertBlock($one, Document::newBlock('tabs', [], 1, [Document::newTab('A'), Document::newTab('B')]));
})->throws(InvalidArgumentException::class, 'inside tabs');

it('syncs tabs: rename, reorder, add, remove, keeping content', function () {
    [$d, $tabsId, [$one, $two]] = docWithTabs();
    $block = Document::newBlock('heading', ['text' => 'Kept']);
    $d = $d->insertBlock($two, $block);

    $d = $d->syncTabs($tabsId, [['id' => $two, 'title' => 'Second'], ['id' => $one, 'title' => 'First'], ['id' => null, 'title' => ' ']]);
    $tabs = $d->find($tabsId)['children'];

    expect(array_column($tabs, 'id'))->toHaveCount(3)->and(array_slice(array_column($tabs, 'id'), 0, 2))->toBe([$two, $one])
        ->and(array_map(fn ($t) => $t['props']['title'], $tabs))->toBe(['Second', 'First', 'Tab 3'])
        ->and($tabs[0]['children'][0]['id'])->toBe($block['id']);

    $d = $d->syncTabs($tabsId, [['id' => $one, 'title' => 'Only'], ['id' => $tabs[2]['id'], 'title' => 'New']]);
    expect($d->has($two))->toBeFalse()->and($d->has($block['id']))->toBeFalse();
});

it('never goes below two tabs', function () {
    [$d, $tabsId, [$one]] = docWithTabs();
    $d->syncTabs($tabsId, [['id' => $one, 'title' => 'Alone']]);
})->throws(InvalidArgumentException::class, 'at least 2');

it('refuses to remove a tab when only two are left, but allows it with three', function () {
    [$d, $tabsId, [$one]] = docWithTabs();
    expect(fn () => $d->remove($one))->toThrow(InvalidArgumentException::class);

    $d = $d->syncTabs($tabsId, [['id' => $one, 'title' => 'A'], ['id' => null, 'title' => 'B'], ['id' => null, 'title' => 'C']]);
    expect(count($d->remove($one)->find($tabsId)['children']))->toBe(2);
});

it('duplicates a tabs block with fresh ids all the way down', function () {
    [$d, $tabsId, [$one]] = docWithTabs();
    $d = $d->insertBlock($one, Document::newBlock('heading', ['text' => 'Deep']))->duplicate($tabsId);
    $ids = [];
    array_walk_recursive($d->toArray(), function ($v, $k) use (&$ids) {
        if ($k === 'id') {
            $ids[] = $v;
        }
    });

    expect($ids)->toHaveCount(count(array_unique($ids)));
});

it('drops malformed nodes instead of storing them, so a tampered tree cannot break rendering', function () {
    $d = Document::fromArray(['nodes' => [
        ['junk' => 1],
        'text',
        ['id' => 'r1', 'type' => 'row', 'props' => 'oops', 'children' => [
            ['id' => 'c1', 'type' => 'column', 'props' => ['span' => ['base' => 12]], 'children' => [['nope' => true], ['id' => 'b1', 'type' => 'heading', 'props' => ['text' => 'ok']]]],
            ['id' => 5, 'type' => 'column'],
        ]],
    ]]);

    expect($d->toArray()['nodes'])->toHaveCount(1)
        ->and($d->rows[0]['props'])->toBe([])
        ->and($d->rows[0]['children'])->toHaveCount(1)
        ->and($d->rows[0]['children'][0]['children'])->toHaveCount(1)
        ->and($d->has('b1'))->toBeTrue();
});
