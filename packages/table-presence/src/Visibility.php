<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

/**
 * Who sees a member's presence: the whole table, by default, the leads only — the game master and their assistants —
 * or nobody but the member. A member hidden from a viewer is shown to them as offline, never as hidden.
 */
enum Visibility: string
{
    case Table = 'table';
    case Leads = 'leads';
    case Nobody = 'nobody';
}
