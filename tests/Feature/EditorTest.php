<?php

use Livewire\Livewire;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Filament\Resources\PageResource\Pages\EditContent;
use Qowwa\PageBuilder\Models\Page;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Workbench\App\Models\User;

beforeEach(function () {
    $this->user = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']);
    $this->page = Page::create(['title' => 'P', 'slug' => 'p', 'status' => 'draft', 'content' => Document::empty()]);
    $this->actingAs($this->user);
});

it('requires a signed-in panel user for the canvas', function () {
    auth()->logout();
    $this->get("/admin/page-builder/canvas/{$this->page->id}")->assertRedirect();
});

it('renders the canvas with data-pb hooks and the overlay script', function () {
    $this->page->update(['content' => Document::empty()->addRow(Document::newRow([6, 6]))]);

    $this->get("/admin/page-builder/canvas/{$this->page->id}")
        ->assertOk()
        ->assertSee('data-pb-root', false)
        ->assertSee('data-pb-type="column"', false)
        ->assertSee('__pbCanvas', false);
});

it('builds a page: row, columns, resize, block, settings, save', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->call('addRow')
        ->assertSet('dirty', true)
        ->assertDispatched('pb-patch');

    $doc = Document::fromArray($c->get('tree'));
    $c->call('addColumn', $doc->rows[0]['id']);
    $doc = Document::fromArray($c->get('tree'));
    [$left, $right] = array_column($doc->rows[0]['children'], 'id');

    $c->call('resizeColumn', $left, 8)->call('addColumn', $doc->rows[0]['id']);
    $c->mountAction('addBlock', ['columnId' => $right, 'index' => null])
        ->setActionData(['type' => 'heading'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    // Adding a block goes straight to its settings.
    $c->assertActionMounted('settings');
    $c->callMountedAction();

    $doc = Document::fromArray($c->get('tree'));
    $heading = $doc->rows[0]['children'][1]['children'][0];
    expect($heading['type'])->toBe('heading')->and($heading['props']['text'])->toBe('Your heading');

    $c->mountAction('settings', ['id' => $heading['id']])
        ->assertActionDataSet(['text' => 'Your heading'])
        ->setActionData(['text' => 'Changed', 'level' => 'h3', 'align' => 'center'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $c->call('save')->assertSet('dirty', false);

    $saved = $this->page->refresh()->content;
    expect($saved->find($heading['id'])['props']['text'])->toBe('Changed')
        ->and(count($saved->rows[0]['children']))->toBe(3);
});

it('keeps an unsaved draft across reloads and discards it on request', function () {
    Livewire::test(EditContent::class, ['record' => $this->page->id])->call('addRow');

    $again = Livewire::test(EditContent::class, ['record' => $this->page->id])->assertSet('dirty', true);
    expect($again->get('tree')['nodes'])->toHaveCount(1);

    $again->call('discard');
    expect(Livewire::test(EditContent::class, ['record' => $this->page->id])->get('tree')['nodes'])->toBeEmpty();
});

it('adds a one-column row from the canvas message (regression: int layout TypeError)', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->call('addRow', null)->call('addRow', null)->call('addRow', 1);

    $rows = Document::fromArray($c->get('tree'))->rows;
    expect($rows)->toHaveCount(3)
        ->and(array_map(fn ($r) => count($r['children']), $rows))->toBe([1, 1, 1])
        ->and(Document::effectiveSpan($rows[0]['children'][0]))->toBe(12);
});

it('undoes and redoes one user action at a time', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->assertSet('canUndo', false)
        ->call('addRow');
    $row = Document::fromArray($c->get('tree'))->rows[0]['id'];
    $c->call('addColumn', $row);
    $cols = array_column(Document::fromArray($c->get('tree'))->rows[0]['children'], 'id');
    $c->call('resizeColumn', $cols[0], 9)->assertSet('canUndo', true);

    $spans = fn () => array_map(fn ($col) => Document::effectiveSpan($col), Document::fromArray($c->get('tree'))->rows[0]['children'] ?? []);
    expect($spans())->toBe([9, 3]);

    $c->call('undo');
    expect($spans())->toBe([6, 6]);
    $c->call('undo');
    expect($spans())->toBe([12]);
    $c->assertSet('canRedo', true)->call('redo');
    expect($spans())->toBe([6, 6]);

    // A new action clears the redo stack.
    $c->call('addRow')->assertSet('canRedo', false);
});

it('clears history on save', function () {
    Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->call('addRow')->assertSet('canUndo', true)
        ->call('save')->assertSet('canUndo', false)->assertSet('canRedo', false);
});

it('asks before deleting and can be undone', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])->call('addRow');
    $row = Document::fromArray($c->get('tree'))->rows[0]['id'];

    $c->mountAction('delete', ['id' => $row])->callMountedAction();
    expect(Document::fromArray($c->get('tree'))->isEmpty())->toBeTrue();

    $c->call('undo');
    expect(Document::fromArray($c->get('tree'))->has($row))->toBeTrue();
});

it('never offers technical fields to editors', function () {
    foreach (app(BlockRegistry::class)->all() as $class) {
        $names = array_map(fn ($c) => $c->getName(), $class::settingsSchema());
        expect($names)->not->toContain('css_class');
    }
});
