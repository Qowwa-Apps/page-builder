<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder;

use Qowwa\PageBuilder\Models\Page;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Qowwa\PageBuilder\Themes\ThemeResolver;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class PageBuilderServiceProvider extends PackageServiceProvider
{
    public static string $name = 'page-builder';

    public function configurePackage(Package $package): void
    {
        $package->name(self::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('web');
    }

    public function packageRegistered(): void
    {
        // singletonIf: a panel may already have registered plugin blocks before this provider runs.
        $this->app->singletonIf(BlockRegistry::class);
        $this->app->singleton(ThemeResolver::class);
        $this->app->singleton(Renderer::class);
    }

    public function packageBooted(): void
    {
        // The pages table only exists for the package's own model. A host model brings its own table.
        if (config('page-builder.model') === Page::class) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        // Registered at boot so config('page-builder.blocks') is final (and testable).
        $this->app->make(BlockRegistry::class)->register(config('page-builder.blocks', []));
    }
}
