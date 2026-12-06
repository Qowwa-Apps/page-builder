<?php

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;
use Qowwa\PageBuilder\Blocks\Button;
use Qowwa\PageBuilder\Models\Page;
use Qowwa\PageBuilder\PageBuilderServiceProvider;
use Workbench\App\Models\User;

it('has an English line for every translation key the package uses', function () {
    $missing = [];
    foreach ([__DIR__.'/../../src', __DIR__.'/../../resources/views'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! preg_match('/\.php$/', $file->getFilename())) {
                continue;
            }
            preg_match_all("/(?:__|trans)\\('(page-builder::[a-z_]+\\.[a-z0-9_.]*[a-z0-9_])'/", file_get_contents($file->getPathname()), $found);
            foreach ($found[1] as $key) {
                if (! Lang::has($key, 'en', false)) {
                    $missing[] = $key.' ('.basename($file->getPathname()).')';
                }
            }
        }
    }

    // Keys the code builds at run time.
    foreach (['row', 'column', 'tab', 'element', 'block'] as $node) {
        Lang::has('page-builder::editor.node.'.$node, 'en', false) || $missing[] = 'editor.node.'.$node;
    }

    expect($missing)->toBe([]);
});

it('ships its translations as publishable files', function () {
    expect(ServiceProvider::pathsToPublish(PageBuilderServiceProvider::class, 'page-builder-translations'))->not->toBeEmpty();
});

it('translates block names and falls back to English for lines a language lacks', function () {
    app('translator')->addLines(['blocks.labels.button' => 'Bouton'], 'fr', 'page-builder');
    app()->setLocale('fr');

    expect(Button::label())->toBe('Bouton')
        ->and(Button::styleOptions()['solid'])->toBe('Solid');
});

it('sends the canvas its interface text in the current language', function () {
    $this->actingAs(User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']));
    $page = Page::create(['title' => 'P', 'slug' => 'p', 'status' => 'draft']);
    app('translator')->addLines(['canvas.row' => 'Rangee'], 'fr', 'page-builder');
    app()->setLocale('fr');

    $this->get("/admin/page-builder/canvas/{$page->id}")->assertOk()->assertSee('"row":"Rangee"', false);
});
