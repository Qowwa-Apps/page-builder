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

    public function register(Panel $panel): void
    {
        $panel
            ->resources([PageResource::class])
            ->authenticatedRoutes(fn () => Route::get('page-builder/canvas/{record}', CanvasController::class)->name('page-builder.canvas'));
    }

    public function boot(Panel $panel): void
    {
        app(BlockRegistry::class)->register($this->blocks);
    }
}
