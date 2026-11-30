<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Content;

use Illuminate\Database\Eloquent\Builder;

/**
 * Add to any Eloquent model (that also implements Contracts\PageBuilderModel) to make it editable and renderable by the page builder. The package only
 * talks to a model through the methods below, so a host model with its own columns overrides them.
 *
 * Needs a JSON column for the content (default `content`, see pageBuilderContentColumn()).
 */
trait HasPageBuilderContent
{
    public function initializeHasPageBuilderContent(): void
    {
        $this->mergeCasts([$this->pageBuilderContentColumn() => DocumentCast::class]);
    }

    /** Name of the JSON column that holds the page tree. */
    public function pageBuilderContentColumn(): string
    {
        return 'content';
    }

    public function getPageBuilderContent(): Document
    {
        return $this->getAttribute($this->pageBuilderContentColumn());
    }

    public function setPageBuilderContent(Document $document): void
    {
        $this->setAttribute($this->pageBuilderContentColumn(), $document);
    }

    public function getPageBuilderTitle(): string
    {
        return (string) ($this->getAttributes()['title'] ?? '');
    }

    /** Key of a theme from config('page-builder.themes'); null uses the default theme. */
    public function getPageBuilderTheme(): ?string
    {
        return $this->getAttributes()['theme'] ?? null;
    }

    /**
     * Pages visitors may see. Default: `status = published` and a `published_at` that is empty or past.
     * Override on a model that tracks publishing differently (e.g. an `is_published` flag).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePageBuilderPublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
