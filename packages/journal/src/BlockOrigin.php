<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * Where the text of a block comes from. A proposed block is a suggestion — a draft offered by an assistant, a text
 * offered by another player — that the entry cannot be published with until its writer accepts or rewrites it.
 */
enum BlockOrigin: string
{
    /** Written, or accepted, by the writer of the entry. */
    case Written = 'written';

    /** Assembled from an event of the session; the writer publishing the entry publishes it. */
    case Assembled = 'assembled';

    /** Proposed to the writer, who accepts or rewrites it before the entry is published. */
    case Proposed = 'proposed';
}
