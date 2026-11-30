<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Content\HasPageBuilderContent;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;

/**
 * @property Document $content
 * @property string $title
 * @property string|null $theme
 */
class Page extends Model implements PageBuilderModel
{
    use HasPageBuilderContent;

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    public function getTable(): string
    {
        return config('page-builder.table', 'pages');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $this->scopePageBuilderPublished($query);
    }
}
