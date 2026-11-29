<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Resources\PageResource\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Editor\Draft;
use Qowwa\PageBuilder\Editor\History;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\Models\Page as PageModel;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Qowwa\PageBuilder\Themes\ThemeResolver;

/**
 * The visual editor: a toolbar + the live page in an iframe. The iframe (canvas) reports user
 * intent via postMessage; this page applies it to the Document and pushes fresh HTML back.
 * All tree changes go through Document's pure operations. Editors are non-technical: nothing
 * here may ask for CSS, ratios or code (ADR-0006).
 */
class EditContent extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PageResource::class;

    protected string $view = 'page-builder::editor.edit-content';

    /** @var array<string, mixed> serialisable Document state */
    public array $tree = [];

    public bool $dirty = false;

    public bool $canUndo = false;

    public bool $canRedo = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $page = $this->page();
        abort_unless(PageResource::canEdit($page), 403);

        $this->tree = (Draft::get($this->userId(), $this->record->getKey()) ?? $page->content)->toArray();
        $this->dirty = Draft::get($this->userId(), $this->record->getKey()) !== null;
        $this->syncHistoryFlags();
    }

    protected function history(): History
    {
        return new History($this->userId(), $this->record->getKey());
    }

    protected function syncHistoryFlags(): void
    {
        $this->canUndo = $this->history()->canUndo();
        $this->canRedo = $this->history()->canRedo();
    }

    protected function page(): PageModel
    {
        /** @var PageModel $page */
        $page = $this->record;

        return $page;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Edit content: '.$this->page()->title;
    }

    #[Computed]
    public function canvasUrl(): string
    {
        return route(Filament::getCurrentPanel()->generateRouteName('page-builder.canvas'), ['record' => $this->record->getKey()]);
    }

    protected function document(): Document
    {
        return Document::fromArray($this->tree);
    }

    protected function userId(): int|string
    {
        return Filament::auth()->id();
    }

    // ---- state changes (called by the canvas bridge) -------------------------------------------

    /**
     * Apply a pure Document operation, persist the draft, and tell the canvas what to repaint.
     * $rowId limits repainting to one row when the change cannot affect row order/count.
     */
    protected function apply(Document $next, ?string $rowId = null, bool $record = true): void
    {
        if ($record) {
            $this->history()->push($this->document());
        }
        $this->tree = $next->toArray();
        $this->dirty = true;
        Draft::put($this->userId(), $this->record->getKey(), $next);

        $renderer = app(Renderer::class);
        $theme = app(ThemeResolver::class)->resolve($this->page()->theme);
        if ($rowId !== null && $next->has($rowId)) {
            $html = $renderer->renderRow($next, $rowId, RenderMode::Canvas, $theme);
        } else {
            $rowId = null;
            $html = $renderer->render($next, RenderMode::Canvas, $theme);
        }
        $this->syncHistoryFlags();
        $this->dispatch('pb-patch', rowId: $rowId, html: $html);
    }

    /** New rows start as one full-width column; editors add columns and drag to size them. */
    public function addRow(?int $index = null): void
    {
        $this->apply($this->document()->addRow(Document::newRow([Document::GRID]), $index));
    }

    public function undo(): void
    {
        if ($previous = $this->history()->undo($this->document())) {
            $this->apply($previous, record: false);
        }
    }

    public function redo(): void
    {
        if ($next = $this->history()->redo($this->document())) {
            $this->apply($next, record: false);
        }
    }

    public function addColumn(string $rowId): void
    {
        try {
            $this->apply($this->document()->addColumn($rowId), $rowId);
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->warning()->send();
        }
    }

    public function resizeColumn(string $id, int $span, string $bp = 'md'): void
    {
        abort_unless(in_array($bp, Document::BREAKPOINTS, true), 422);
        $doc = $this->document();
        $this->apply($doc->resizeColumn($id, $span, $bp), $doc->rowIdOf($id));
    }

    public function insertBlock(string $columnId, string $type, ?int $index = null): string
    {
        $class = app(BlockRegistry::class)->resolve($type);
        abort_if($class === null, 422);
        $block = Document::newBlock($type, $class::defaults(), $class::$version);
        $doc = $this->document();
        $this->apply($doc->insertBlock($columnId, $block, $index), $doc->rowIdOf($columnId));

        return $block['id'];
    }

    public function moveNode(string $id, int $dir): void
    {
        $this->apply($this->document()->move($id, $dir));
    }

    public function duplicateNode(string $id): void
    {
        $this->apply($this->document()->duplicate($id));
    }

    public function removeNode(string $id): void
    {
        $this->apply($this->document()->remove($id));
    }

    public function save(): void
    {
        $this->page()->update(['content' => Document::fromArray($this->tree)]);
        Draft::forget($this->userId(), $this->record->getKey());
        $this->history()->clear();
        $this->syncHistoryFlags();
        $this->dirty = false;
        Notification::make()->title('Page saved')->success()->send();
    }

    public function discard(): void
    {
        Draft::forget($this->userId(), $this->record->getKey());
        $this->history()->clear();
        $this->apply($this->page()->refresh()->content, record: false);
        $this->dirty = false;
    }

    // ---- actions (modals) -----------------------------------------------------------------------

    public function addBlockAction(): Action
    {
        $registry = app(BlockRegistry::class);

        return Action::make('addBlock')
            ->modalHeading('Add a block')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Add')
            ->schema([
                ToggleButtons::make('type')
                    ->hiddenLabel()->required()->inline()
                    ->options(collect($registry->grouped())->flatMap(fn ($blocks) => collect($blocks)->map(fn ($c) => $c::label()))->all())
                    ->icons(collect($registry->all())->map(fn ($c) => $c::icon())->all()),
            ])
            ->action(function (array $data, array $arguments): void {
                $id = $this->insertBlock($arguments['columnId'], $data['type'], $arguments['index'] ?? null);
                $this->replaceMountedAction('settings', ['id' => $id]);
            });
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(fn (array $arguments) => 'Delete this '.$this->labelFor($arguments['id'] ?? '').'?')
            ->modalDescription('You can bring it back with Undo.')
            ->modalSubmitActionLabel('Delete')
            ->action(fn (array $arguments) => $this->removeNode($arguments['id']));
    }

    /** Friendly name of a node for headings ("row", "column", "heading"…). */
    protected function labelFor(string $id): string
    {
        $node = $this->document()->find($id);
        if ($node === null) {
            return 'element';
        }
        if (in_array($node['type'], ['row', 'column'], true)) {
            return $node['type'];
        }
        $class = app(BlockRegistry::class)->resolve($node['type']);

        return $class ? strtolower($class::label()) : 'block';
    }

    public function settingsAction(): Action
    {
        return Action::make('settings')
            ->modalHeading(fn (array $arguments) => ucfirst($this->labelFor($arguments['id'] ?? '')).' settings')
            ->modalSubmitActionLabel('Apply')
            ->modalWidth('lg')
            ->slideOver()
            ->fillForm(fn (array $arguments) => $this->document()->find($arguments['id'])['props'] ?? [])
            ->schema(function (array $arguments): array {
                $node = $this->document()->find($arguments['id']);
                if ($node === null) {
                    return [];
                }
                if ($node['type'] === 'row') {
                    return [
                        ToggleButtons::make('gap')->label('Space between columns')->inline()->default('md')
                            ->options(['none' => 'None', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large']),
                        ToggleButtons::make('align')->label('Line up column content')->inline()->default('stretch')
                            ->options(['stretch' => 'Fill height', 'start' => 'Top', 'center' => 'Middle', 'end' => 'Bottom']),
                    ];
                }

                return ($class = app(BlockRegistry::class)->resolve($node['type']))
                    ? $class::settingsSchema()
                    : [];
            })
            ->action(function (array $data, array $arguments): void {
                $doc = $this->document();
                $this->apply($doc->updateProps($arguments['id'], $data), $doc->rowIdOf($arguments['id']));
            });
    }
}
