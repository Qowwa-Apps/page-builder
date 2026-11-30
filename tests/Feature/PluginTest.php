<?php

use Filament\Facades\Filament;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\PageBuilderPlugin;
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
