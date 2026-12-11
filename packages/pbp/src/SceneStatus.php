<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

/**
 * Where a scene stands: open to posts, or archived after its last post went quiet or by its game master.
 */
enum SceneStatus: string
{
    case Open = 'open';
    case Archived = 'archived';
}
