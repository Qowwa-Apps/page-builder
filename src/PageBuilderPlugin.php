<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Route;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\Http\Controllers\CanvasController;
use Qowwa\PageBuilder\Support\BlockRegistry;

final class PageBuilderPlugin implements Plugin
{
    /** @var list<class-string<Blocks\Block>> */
    private array $blocks = [];

    private string $slug = 'page-builder/pages';

    private ?string $navigationLabel = null;

    private ?string $navigationGroup = null;

    private ?int $navigationSort = null;

    private bool $registerResource = true;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'page-builder';
    }

    /** @param list<class-string<Blocks\Block>> $blocks */
    public function blocks(array $blocks): static
    {
        $this->blocks = [...$this->blocks, ...$blocks];

        return $this;
    }

    /** URL segment of the pages resource. Change it when the host panel already has a "pages" resource. */
    public function slug(string $slug): static
    {
        $this->slug = trim($slug, '/');

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function navigationLabel(string $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function getNavigationLabel(): string
    {
        return $this->navigationLabel ?? __('page-builder::resource.pages');
    }

    public function navigationGroup(?string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    /**
     * Pass false when the host has its own resource for the page model: the package's resource is not
     * registered (the canvas route still is). Hosts then reuse EditContent for the editor page.
     */
    public function resource(bool $register = true): static
    {
        $this->registerResource = $register;

        return $this;
    }

    public function register(Panel $panel): void
    {
        if ($this->registerResource) {
            $panel->resources([PageResource::class]);
        }

        $panel
            ->authenticatedRoutes(fn () => Route::get('page-builder/canvas/{record}', CanvasController::class)->name('page-builder.canvas'));

        // Not in boot(): Filament boots a panel only for panel requests, and public pages must render these blocks too.
        app(BlockRegistry::class)->register($this->blocks);
    }

    public function boot(Panel $panel): void
    {
        // Nothing to boot. Blocks are registered in register() so that public pages see them.
    }
}
