<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Qowwa\PageBuilder\Content\Document;
use Workbench\App\Filament\Resources\ArticleResource\Pages\EditArticleContent;
use Workbench\App\Models\Article;
use Workbench\App\Models\User;

beforeEach(function () {
    Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->string('slug')->unique();
        $table->boolean('is_live')->default(false);
        $table->json('layout')->nullable();
        $table->timestamps();
    });

    $this->actingAs(User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']));
    $this->article = Article::create(['title' => 'Hello', 'slug' => 'hello', 'is_live' => true, 'layout' => Document::empty()]);
});

it('edits and saves a host model that keeps its tree in its own column', function () {
    Livewire::test(EditArticleContent::class, ['record' => $this->article->id])
        ->assertOk()
        ->call('addRow')
        ->call('save');

    expect($this->article->fresh()->getPageBuilderContent()->rows)->toHaveCount(1)
        ->and($this->article->fresh()->getAttributes()['layout'])->toContain('"nodes"');
});

it('opens the editor page of the host resource', function () {
    $this->get("/admin/articles/{$this->article->id}/content")->assertOk();
});

it('renders the canvas for a host model', function () {
    config(['page-builder.model' => Article::class]);
    $this->article->setPageBuilderContent(Document::empty()->addRow(Document::newRow([12])));
    $this->article->save();

    $this->get("/admin/page-builder/canvas/{$this->article->id}")
        ->assertOk()
        ->assertSee('data-pb-root', false);
});

it('serves only what the host model calls published', function () {
    config(['page-builder.model' => Article::class]);

    $this->get('/pages/hello')->assertOk();

    $this->article->update(['is_live' => false]);
    $this->get('/pages/hello')->assertNotFound();
});
