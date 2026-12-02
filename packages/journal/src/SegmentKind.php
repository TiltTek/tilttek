<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * The kind of a piece of a block as one reader sees it.
 */
enum SegmentKind: string
{
    /** Plain text, or a mention that leads to no page the reader sees. */
    case Text = 'text';

    /** A mention that leads to a page the reader sees. */
    case Link = 'link';
}
