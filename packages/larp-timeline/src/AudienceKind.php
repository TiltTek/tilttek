<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

/**
 * Who may read an entry: everyone, the organising team only, or the holders of some keys.
 */
enum AudienceKind: string
{
    case Everyone = 'everyone';
    case Team = 'team';
    case Keys = 'keys';
}
