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
