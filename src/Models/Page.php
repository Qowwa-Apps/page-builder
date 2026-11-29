<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Content\HasPageBuilderContent;

/**
 * @property Document $content
 * @property string $title
 * @property string|null $theme
 */
class Page extends Model
{
    use HasPageBuilderContent;

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    public function getTable(): string
    {
        return config('page-builder.table');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
