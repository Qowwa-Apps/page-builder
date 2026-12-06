<?php

use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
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

it('colours the canvas overlay with the panel primary colour, not a fixed indigo', function () {
    Filament::getPanel('admin')->colors(['primary' => Color::Green]);

    $html = $this->get("/admin/page-builder/canvas/{$this->page->id}")->assertOk()->getContent();

    expect($html)->toContain('window.__pbUi=')
        ->toContain(json_encode(Color::Green[600], JSON_UNESCAPED_SLASHES))
        ->and(substr_count($html, '#4f46e5'))->toBe(1); // only the fallback default in canvas.js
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

it('adds tabs with two tabs, edits them in one undo step, and keeps at least two', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])->call('addRow');
    $col = Document::fromArray($c->get('tree'))->rows[0]['children'][0]['id'];

    $c->mountAction('addBlock', ['columnId' => $col, 'index' => null])
        ->setActionData(['type' => 'tabs'])->callMountedAction()->assertHasNoActionErrors();
    $c->unmountAction();

    $tabs = Document::fromArray($c->get('tree'))->find($col)['children'][0];
    expect($tabs['type'])->toBe('tabs')->and($tabs['props']['align'] ?? 'center')->toBe('center')
        ->and(array_map(fn ($t) => $t['props']['title'], $tabs['children']))->toBe(['Tab 1', 'Tab 2']);
    [$t1, $t2] = array_column($tabs['children'], 'id');

    // A block can go into the second tab (and a row-patch carries it).
    $c->call('insertBlock', $t2, 'heading')->assertDispatched('pb-patch');
    expect(Document::fromArray($c->get('tree'))->find($t2)['children'])->toHaveCount(1);

    // Settings: rename, reorder, add a tab. Content of kept tabs survives. One undo step.
    $c->mountAction('settings', ['id' => $tabs['id']])
        ->assertActionDataSet(fn ($data) => count($data['tabs']) === 2 && array_values($data['tabs'])[1]['id'] === $t2)
        ->setActionData(['align' => 'start', 'tabs' => [['id' => $t2, 'title' => 'Second'], ['id' => $t1, 'title' => 'First'], ['id' => null, 'title' => 'Third']]])
        ->callMountedAction()->assertHasNoActionErrors();

    $after = Document::fromArray($c->get('tree'))->find($tabs['id']);
    expect(array_map(fn ($t) => $t['props']['title'], $after['children']))->toBe(['Second', 'First', 'Third'])
        ->and($after['props']['align'])->toBe('start')
        ->and($after['children'][0]['children'])->toHaveCount(1);

    $c->call('undo');
    $undone = Document::fromArray($c->get('tree'))->find($tabs['id']);
    expect(array_map(fn ($t) => $t['props']['title'], $undone['children']))->toBe(['Tab 1', 'Tab 2'])
        ->and($undone['props']['align'] ?? 'center')->toBe('center');

    // With two tabs left, deleting one is refused politely and nothing changes.
    $c->call('removeNode', $t1);
    expect(Document::fromArray($c->get('tree'))->find($tabs['id'])['children'])->toHaveCount(2);
});

it('does not offer tabs inside a tab', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])->call('addRow');
    $col = Document::fromArray($c->get('tree'))->rows[0]['children'][0]['id'];
    $c->call('insertBlock', $col, 'tabs');
    $tab = Document::fromArray($c->get('tree'))->find($col)['children'][0]['children'][0]['id'];

    $c->mountAction('addBlock', ['columnId' => $tab, 'index' => null])
        ->setActionData(['type' => 'tabs'])->callMountedAction()->assertHasActionErrors(['type']);
});

it('shows and saves an old button in its current shape', function () {
    $doc = Document::empty()->addRow(Document::newRow([12]));
    $old = Document::newBlock('button', ['label' => 'Go', 'url' => '/go', 'variant' => 'secondary', 'align' => 'start'], 1);
    $this->page->update(['content' => $doc->insertBlock($doc->rows[0]['children'][0]['id'], $old)]);

    Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->mountAction('settings', ['id' => $old['id']])
        ->assertActionDataSet(['style' => 'solid', 'color' => 'secondary'])
        ->setActionData(['color' => 'primary', 'style' => 'outline'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->call('save');

    $saved = $this->page->refresh()->content->find($old['id']);
    expect($saved['v'])->toBe(2)
        ->and($saved['props'])->not->toHaveKey('variant')
        ->and($saved['props'])->toMatchArray(['style' => 'outline', 'color' => 'primary', 'label' => 'Go']);
});

it('re-checks edit permission on every editor request, not only on first load', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id]);

    Gate::before(fn ($user, string $ability) => $ability === 'update' ? false : null);

    $c->call('addRow')->assertForbidden();

    expect(Document::fromArray($this->page->fresh()->getPageBuilderContent()->toArray())->isEmpty())->toBeTrue();
});

it('cannot be handed a different tree from the browser', function () {
    Livewire::test(EditContent::class, ['record' => $this->page->id])
        ->set('tree', ['nodes' => [['junk' => 1]]]);
})->throws(CannotUpdateLockedPropertyException::class);

it('ignores stale node ids instead of failing', function () {
    $c = Livewire::test(EditContent::class, ['record' => $this->page->id])->call('addRow');
    $before = $c->get('tree');

    $c->call('moveNode', 'nope', 1)->call('duplicateNode', 'nope')->call('resizeColumn', 'nope', 6)->assertOk();

    expect($c->get('tree'))->toBe($before);
});
