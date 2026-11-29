<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Content;

/**
 * Add to any Eloquent model that has a JSON `content` column to make it
 * editable and renderable by the page builder.
 */
trait HasPageBuilderContent
{
    public function initializeHasPageBuilderContent(): void
    {
        $this->mergeCasts(['content' => DocumentCast::class]);
    }
}
