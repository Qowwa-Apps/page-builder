<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;
use Qowwa\PageBuilder\Blocks\Block;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\PageBuilderPlugin;
use Qowwa\PageBuilder\PageBuilderServiceProvider;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Workbench\App\Models\User;

it('serves the pages resource under page-builder/pages by default, away from host "pages" resources', function () {
    $this->actingAs(User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']));

    expect(PageResource::getSlug())->toBe('page-builder/pages')
        ->and(PageResource::getUrl())->toEndWith('/admin/page-builder/pages')
        ->and(PageResource::getNavigationLabel())->toBe('Pages')
        ->and(PageResource::getNavigationGroup())->toBeNull();

    $this->get('/admin/page-builder/pages')->assertOk();
});

it('takes slug and navigation from the plugin', function () {
    /** @var PageBuilderPlugin $plugin */
    $plugin = Filament::getCurrentPanel()->getPlugin('page-builder');
    $plugin->slug('/builder-pages/')->navigationLabel('Builder pages')->navigationGroup('Content')->navigationSort(3);

    expect(PageResource::getSlug())->toBe('builder-pages')
        ->and(PageResource::getNavigationLabel())->toBe('Builder pages')
        ->and(PageResource::getNavigationGroup())->toBe('Content')
        ->and(PageResource::getNavigationSort())->toBe(3);
});

it('registers plugin blocks when the plugin is registered, without booting the panel (public pages never boot it)', function () {
    $block = new class extends Block
    {
        public static function name(): string
        {
            return 'plugin-only';
        }

        public static function schema(): array
        {
            return [];
        }

        public static function view(): string
        {
            return 'page-builder::blocks.heading';
        }
    };

    (new PageBuilderPlugin)->blocks([$block::class])->register(Panel::make()->id('probe'));

    expect(app(BlockRegistry::class)->resolve('plugin-only'))->toBe($block::class);
});

it('does not publish the migration, because the package already loads it', function () {
    expect(ServiceProvider::pathsToPublish(PageBuilderServiceProvider::class, 'page-builder-migrations'))->toBeEmpty()
        ->and(array_map('realpath', app('migrator')->paths()))->toContain(realpath(__DIR__.'/../../database/migrations'));
});
