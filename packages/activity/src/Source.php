<?php

declare(strict_types=1);

namespace Tilttek\Activity;

/**
 * Who asks the journal to record a gesture: the application's own code on the server, which saw the gesture happen,
 * or a client — a game in the member's browser, a companion app — authenticated by a token, whose numbers the member
 * can forge. Each verb says which it trusts.
 */
enum Source: string
{
    case Server = 'server';
    case Client = 'client';
}
