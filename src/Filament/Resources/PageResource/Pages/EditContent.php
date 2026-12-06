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
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Content\DocumentException;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;
use Qowwa\PageBuilder\Editor\Draft;
use Qowwa\PageBuilder\Editor\History;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Qowwa\PageBuilder\Support\Palette;
use Qowwa\PageBuilder\Themes\ThemeResolver;

/**
 * The visual editor: a toolbar + the live page in an iframe. The iframe (canvas) reports user
 * intent via postMessage; this page applies it to the Document and pushes fresh HTML back.
 * All tree changes go through Document's pure operations. Editors are non-technical: nothing
 * here may ask for CSS, ratios or code.
 */
class EditContent extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PageResource::class;

    protected string $view = 'page-builder::editor.edit-content';

    /** @var array<string, mixed> serialisable Document state. Locked: the browser asks for changes, it never sets the tree. */
    #[Locked]
    public array $tree = [];

    public bool $dirty = false;

    public bool $canUndo = false;

    public bool $canRedo = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $page = $this->page();
        abort_unless(static::getResource()::canEdit($page), 403);

        $this->tree = (Draft::get($this->userId(), $this->record->getKey()) ?? $page->getPageBuilderContent())->toArray();
        $this->dirty = Draft::get($this->userId(), $this->record->getKey()) !== null;
        $this->syncHistoryFlags();
    }

    /** Runs on every Livewire request: a permission revoked while the editor is open takes effect at once. */
    public function hydrate(): void
    {
        abort_unless(static::getResource()::canEdit($this->page()), 403);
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

    /** @return Model&PageBuilderModel */
    protected function page(): Model
    {
        /** @var Model&PageBuilderModel $page */
        $page = $this->record;

        return $page;
    }

    public function getTitle(): string|Htmlable
    {
        return __('page-builder::editor.edit_content_title', ['title' => $this->page()->getPageBuilderTitle()]);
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
        $theme = app(ThemeResolver::class)->resolve($this->page()->getPageBuilderTheme());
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
            Notification::make()->title($this->messageFor($e))->warning()->send();
        }
    }

    public function resizeColumn(string $id, int $span, string $bp = 'md'): void
    {
        abort_unless(in_array($bp, Document::BREAKPOINTS, true), 422);
        $this->tryApply(function () use ($id, $span, $bp): void {
            $doc = $this->document();
            $this->apply($doc->resizeColumn($id, $span, $bp), $doc->rowIdOf($id));
        });
    }

    public function insertBlock(string $columnId, string $type, ?int $index = null): string
    {
        $class = app(BlockRegistry::class)->resolve($type);
        abort_if($class === null, 422);
        $block = Document::newBlock($type, $class::defaults(), $class::$version, $class::isContainer() ? $class::defaultChildren() : null);
        $doc = $this->document();
        try {
            $this->apply($doc->insertBlock($columnId, $block, $index), $doc->rowIdOf($columnId));
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($this->messageFor($e))->warning()->send();

            return '';
        }

        return $block['id'];
    }

    public function moveNode(string $id, int $dir): void
    {
        $this->tryApply(fn () => $this->apply($this->document()->move($id, $dir)));
    }

    public function duplicateNode(string $id): void
    {
        $this->tryApply(fn () => $this->apply($this->document()->duplicate($id)));
    }

    /** Plain-language text for a refused operation: translated when the Document gave a key. */
    protected function messageFor(InvalidArgumentException $e): string
    {
        return $e instanceof DocumentException ? __($e->translationKey, $e->replace) : $e->getMessage();
    }

    /** A request can name an item that was just removed (a second tab, an old click): say so plainly and carry on. */
    protected function tryApply(\Closure $operation): void
    {
        try {
            $operation();
        } catch (InvalidArgumentException) {
            Notification::make()->title(__('page-builder::editor.that_part_of_the_page'))->warning()->send();
        }
    }

    public function removeNode(string $id): void
    {
        try {
            $this->apply($this->document()->remove($id));
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($this->messageFor($e))->warning()->send();
        }
    }

    public function save(): void
    {
        $page = $this->page();
        $page->setPageBuilderContent(Document::fromArray($this->tree));
        $page->save();
        Draft::forget($this->userId(), $this->record->getKey());
        $this->history()->clear();
        $this->syncHistoryFlags();
        $this->dirty = false;
        Notification::make()->title(__('page-builder::editor.page_saved'))->success()->send();
    }

    public function discard(): void
    {
        Draft::forget($this->userId(), $this->record->getKey());
        $this->history()->clear();
        $this->apply($this->page()->refresh()->getPageBuilderContent(), record: false);
        $this->dirty = false;
    }

    // ---- actions (modals) -----------------------------------------------------------------------

    public function addBlockAction(): Action
    {
        $registry = app(BlockRegistry::class);

        return Action::make('addBlock')
            ->modalHeading(__('page-builder::editor.add_a_block'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel(__('page-builder::editor.add'))
            ->schema(function (array $arguments) use ($registry): array {
                // A tab holds ordinary blocks only: no tabs inside tabs.
                $insideTab = ($this->document()->find($arguments['columnId'] ?? '')['type'] ?? null) === 'tab';
                $blocks = collect($registry->all())->reject(fn ($c) => $insideTab && $c::isContainer());

                return [
                    ToggleButtons::make('type')
                        ->hiddenLabel()->required()->inline()
                        ->options(collect($registry->grouped())->flatMap(fn ($group) => collect($group)->only($blocks->keys()->all())->map(fn ($c) => $c::label()))->all())
                        ->icons($blocks->map(fn ($c) => $c::icon())->all()),
                ];
            })
            ->action(function (array $data, array $arguments): void {
                $id = $this->insertBlock($arguments['columnId'], $data['type'], $arguments['index'] ?? null);
                if ($id !== '') {
                    $this->replaceMountedAction('settings', ['id' => $id]);
                }
            });
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(fn (array $arguments) => __('page-builder::editor.delete_this', ['name' => $this->labelFor($arguments['id'] ?? '')]))
            ->modalDescription(__('page-builder::editor.you_can_bring_it_back'))
            ->modalSubmitActionLabel(__('page-builder::editor.delete'))
            ->action(fn (array $arguments) => $this->removeNode($arguments['id']));
    }

    /** Friendly name of a node for headings ("row", "column", "heading"…). */
    protected function labelFor(string $id): string
    {
        $node = $this->document()->find($id);
        if ($node === null) {
            return __('page-builder::editor.node.element');
        }
        if (in_array($node['type'], ['row', 'column', 'tab'], true)) {
            return __('page-builder::editor.node.'.$node['type']);
        }
        $class = app(BlockRegistry::class)->resolve($node['type']);

        return $class ? mb_strtolower($class::label()) : __('page-builder::editor.node.block');
    }

    public function settingsAction(): Action
    {
        return Action::make('settings')
            ->modalHeading(fn (array $arguments) => __('page-builder::editor.settings_title', ['name' => mb_convert_case($this->labelFor($arguments['id'] ?? ''), MB_CASE_TITLE)]))
            ->modalSubmitActionLabel(__('page-builder::editor.apply'))
            ->modalWidth('lg')
            ->slideOver()
            ->fillForm(function (array $arguments): array {
                $class = app(BlockRegistry::class)->resolve($this->document()->find($arguments['id'])['type'] ?? '');
                $node = $class
                    ? $this->document()->upgradeBlock($arguments['id'], $class)->find($arguments['id'])
                    : $this->document()->find($arguments['id']);

                return $node === null ? [] : ($class ? $class::settingsState($node) : ($node['props'] ?? []));
            })
            ->schema(function (array $arguments): array {
                $node = $this->document()->find($arguments['id']);
                if ($node === null) {
                    return [];
                }
                if ($node['type'] === 'row') {
                    return [
                        ToggleButtons::make('gap')->label(__('page-builder::editor.space_between_columns'))->inline()->default('md')
                            ->options(['none' => __('page-builder::editor.none'), 'sm' => __('page-builder::editor.small'), 'md' => __('page-builder::editor.medium'), 'lg' => __('page-builder::editor.large')]),
                        ToggleButtons::make('align')->label(__('page-builder::editor.line_up_column_content'))->inline()->default('stretch')
                            ->options(['stretch' => __('page-builder::editor.fill_height'), 'start' => __('page-builder::editor.top'), 'center' => __('page-builder::editor.middle'), 'end' => __('page-builder::editor.bottom')]),
                    ];
                }

                Palette::use($this->page()->getPageBuilderTheme());

                return ($class = app(BlockRegistry::class)->resolve($node['type']))
                    ? $class::settingsSchema()
                    : [];
            })
            ->action(function (array $data, array $arguments): void {
                $doc = $this->document();
                $class = app(BlockRegistry::class)->resolve($doc->find($arguments['id'])['type'] ?? '');
                $next = $class
                    ? $class::applySettings($doc->upgradeBlock($arguments['id'], $class), $arguments['id'], $data)
                    : $doc->updateProps($arguments['id'], $data);
                $this->apply($next, $doc->rowIdOf($arguments['id']));
            });
    }
}
