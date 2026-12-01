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
     * An unsaved copy of this page for "Duplicate": same content, a new title and slug, not public.
     * Override the pieces below (or this method) when the model's columns differ.
     */
    public function replicateForPageBuilder(): static
    {
        $copy = $this->replicate();
        $attributes = $this->getAttributes();

        if (array_key_exists('title', $attributes)) {
            $copy->setAttribute('title', $this->getPageBuilderTitle().' (copy)');
        }

        if (array_key_exists('slug', $attributes)) {
            $copy->setAttribute('slug', $this->uniquePageBuilderSlug((string) $attributes['slug']));
        }

        $copy->makePageBuilderDraft();

        return $copy;
    }

    /** Take the copy out of public view. Default: `status = draft`, no publish date. */
    public function makePageBuilderDraft(): void
    {
        $attributes = $this->getAttributes();

        if (array_key_exists('status', $attributes)) {
            $this->setAttribute('status', 'draft');
        }

        if (array_key_exists('published_at', $attributes)) {
            $this->setAttribute('published_at', null);
        }
    }

    /** `about` → `about-copy`, then `about-copy-2`, `about-copy-3`… until nothing uses it. */
    protected function uniquePageBuilderSlug(string $slug): string
    {
        $base = $slug.'-copy';
        $candidate = $base;

        for ($n = 2; static::query()->where('slug', $candidate)->exists(); $n++) {
            $candidate = $base.'-'.$n;
        }

        return $candidate;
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
