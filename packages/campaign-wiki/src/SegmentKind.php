<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * What a piece of a block shows.
 */
enum SegmentKind: string
{
    /** Plain text, or a mention its reader may not follow. */
    case Text = 'text';

    /** A mention of a page its reader sees: a link to it. */
    case Link = 'link';

    /** A mention of a name no page holds yet, shown to the game master only, who may write it. */
    case Wanted = 'wanted';
}
