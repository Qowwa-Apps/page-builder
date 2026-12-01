<?php

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Qowwa\PageBuilder\Content\HasPageBuilderContent;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;

/** A host model with its own columns: the tree lives in `layout`, publishing is an `is_live` flag. */
class Article extends Model implements PageBuilderModel
{
    use HasPageBuilderContent;

    protected $guarded = [];

    protected $casts = ['is_live' => 'boolean'];

    public function pageBuilderContentColumn(): string
    {
        return 'layout';
    }

    public function makePageBuilderDraft(): void
    {
        $this->is_live = false;
    }

    public function scopePageBuilderPublished(Builder $query): Builder
    {
        return $query->where('is_live', true);
    }
}
