<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Content;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/** @implements CastsAttributes<Document, Document|array<string, mixed>|null> */
final class DocumentCast implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes): Document
    {
        return Document::fromArray($value ? json_decode($value, true) : null);
    }

    public function set($model, string $key, $value, array $attributes): array
    {
        $document = $value instanceof Document ? $value : Document::fromArray($value);

        return [$key => json_encode($document->toArray(), JSON_THROW_ON_ERROR)];
    }
}
