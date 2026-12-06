<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Filament\Resources\PageResource\Pages\ListPages;
use Qowwa\PageBuilder\Models\Page;
use Workbench\App\Models\Article;
use Workbench\App\Models\User;

function pageWithRow(): Page
{
    $row = Document::newRow([12]);
    $doc = Document::empty()->addRow($row)
        ->insertBlock($row['children'][0]['id'], Document::newBlock('heading', ['text' => 'Pre-built', 'level' => 'h2', 'align' => 'start']));

    return Page::create([
        'title' => 'About', 'slug' => 'about', 'status' => 'published', 'published_at' => now()->subDay(), 'content' => $doc,
    ]);
}

beforeEach(function () {
    $this->actingAs(User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']));
});

it('duplicates a page as a draft with the same content and opens it in the editor', function () {
    $page = pageWithRow();

    Livewire::test(ListPages::class)
        ->callTableAction('duplicatePage', $page)
        ->assertHasNoTableActionErrors();

    $copy = Page::where('slug', 'about-copy')->firstOrFail();

    expect($copy->title)->toBe('About (copy)')
        ->and($copy->status)->toBe('draft')
        ->and($copy->published_at)->toBeNull()
        ->and($copy->getPageBuilderContent()->toArray())->toBe($page->getPageBuilderContent()->toArray())
        ->and($page->fresh()->status)->toBe('published')
        ->and(Page::count())->toBe(2);
});

it('never reuses a slug when duplicating twice', function () {
    $page = pageWithRow();

    $page->replicateForPageBuilder()->save();
    $page->replicateForPageBuilder()->save();

    expect(Page::pluck('slug')->all())->toEqualCanonicalizing(['about', 'about-copy', 'about-copy-2']);
});

it('lets a host model decide what a draft is', function () {
    Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->string('slug')->unique();
        $table->boolean('is_live')->default(false);
        $table->json('layout')->nullable();
        $table->timestamps();
    });
    $article = Article::create(['title' => 'Hello', 'slug' => 'hello', 'is_live' => true, 'layout' => Document::empty()->addRow(Document::newRow([12]))]);

    $copy = $article->replicateForPageBuilder();
    $copy->save();

    expect($copy->slug)->toBe('hello-copy')
        ->and($copy->is_live)->toBeFalse()
        ->and($article->fresh()->is_live)->toBeTrue()
        ->and($copy->getPageBuilderContent()->toArray())->toBe($article->getPageBuilderContent()->toArray());
});

it('does not duplicate a page for a user who may not create pages', function () {
    $page = pageWithRow();

    Gate::before(fn ($user, string $ability) => $ability === 'create' ? false : null);

    Livewire::test(ListPages::class)->assertTableActionHidden('duplicatePage', $page);

    expect(Page::count())->toBe(1);
});
