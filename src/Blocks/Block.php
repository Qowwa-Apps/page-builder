<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Qowwa\PageBuilder\Content\Document;

/**
 * The public contract of a block. The package owns the markup and behaviour;
 * the host site's theme owns how it looks (see docs/theming.md).
 *
 * name() is stored in content JSON forever: never rename it. Bump $version and
 * handle the migration in upgrade() instead.
 */
abstract class Block
{
    /** Schema version of this block's props. */
    public static int $version = 1;

    /** Stable machine name stored in the document. */
    abstract public static function name(): string;

    /** Name shown in the block picker. Translated through `blocks.labels.{name}` when that key exists. */
    public static function label(): string
    {
        $key = 'page-builder::blocks.labels.'.static::name();

        return Lang::has($key) ? __($key) : Str::headline(static::name());
    }

    public static function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public static function category(): string
    {
        return 'Content';
    }

    /** Filament form components shown in the block's settings modal. @return array<int, mixed> */
    abstract public static function schema(): array;

    /** Props a freshly inserted block starts with. @return array<string, mixed> */
    public static function defaults(): array
    {
        return [];
    }

    /** Blade view used for both the public page and the editor canvas. */
    public static function view(): string
    {
        return 'page-builder::blocks.'.static::name();
    }

    /** Migrate props saved with an older $version. @param array<string, mixed> $props @return array<string, mixed> */
    public static function upgrade(array $props, int $from): array
    {
        return $props;
    }

    /** True for blocks that hold other nodes (e.g. Tabs); they receive `$panels` in their view. */
    public static function isContainer(): bool
    {
        return false;
    }

    /** Child nodes a freshly inserted container block starts with. @return list<array<string, mixed>> */
    public static function defaultChildren(): array
    {
        return [];
    }

    /** What the settings form is filled with for an existing node. @param array<string, mixed> $node @return array<string, mixed> */
    public static function settingsState(array $node): array
    {
        return $node['props'] ?? [];
    }

    /** Applies submitted settings to the document as ONE change (one undo step). @param array<string, mixed> $data */
    public static function applySettings(Document $document, string $id, array $data): Document
    {
        return $document->updateProps($id, static::prepareSettings($data));
    }

    /**
     * Last chance to adjust submitted settings before they are stored (e.g. measure an uploaded image).
     * Must stay free of side effects other than reading.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareSettings(array $data): array
    {
        return $data;
    }

    /**
     * Batch-load whatever the views need for ALL nodes of this type at once (avoids N+1).
     *
     * @param  array<string, array<string, mixed>>  $propsById
     * @return array<string, array<string, mixed>> extra view data keyed by node id
     */
    public static function prepare(array $propsById): array
    {
        return [];
    }

    /**
     * Schema shown to editors. Editors are non-technical: no CSS classes or code here.
     * Developers style blocks through the theme (tokens, class maps) or publishable views.
     * A legacy `css_class` prop is still rendered if present in stored content.
     *
     * @return array<int, mixed>
     */
    final public static function settingsSchema(): array
    {
        return static::schema();
    }
}
