<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Content;

use InvalidArgumentException;

/**
 * A refused Document operation that an editor can understand ("a row holds at most 12 columns").
 * Document stays free of framework helpers: the message is English, and the editor translates
 * `translationKey` (with `replace`) when it shows the notice.
 */
final class DocumentException extends InvalidArgumentException
{
    /** @param array<string, scalar> $replace */
    public function __construct(string $message, public readonly string $translationKey, public readonly array $replace = [])
    {
        parent::__construct($message);
    }
}
