<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * What a milestone of the campaign marks.
 */
enum MilestoneKind: string
{
    /** A character reached a level, read from the progression of the campaign. */
    case Level = 'level';

    /** A step of the story: an arc closed, a chapter begun. */
    case Story = 'story';

    /** A memorable moment the game master noted, for the campaign's recap. */
    case Highlight = 'highlight';
}
