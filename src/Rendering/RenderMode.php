<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Rendering;

enum RenderMode
{
    /** Clean markup for visitors. */
    case Public;
    /** Same markup plus data-pb-* hooks, so the editor can address nodes. */
    case Canvas;
}
