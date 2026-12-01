<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Contracts;

use Qowwa\PageBuilder\Content\Document;

/**
 * What the package needs from a model. `HasPageBuilderContent` implements all of it with defaults,
 * so a host model usually just does: `class Page extends Model implements PageBuilderModel { use HasPageBuilderContent; }`
 */
interface PageBuilderModel
{
    public function getPageBuilderContent(): Document;

    public function setPageBuilderContent(Document $document): void;

    public function getPageBuilderTitle(): string;

    public function getPageBuilderTheme(): ?string;

    /** An unsaved draft copy of this page (title, slug and publish state already adjusted). */
    public function replicateForPageBuilder(): static;
}
