<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

/**
 * Why a collection file cannot say which games a member no longer owns: it is added to the shelf instead.
 */
enum SyncRefusal: string
{
    /** A row could not be read: its game would look like one the member gave away. */
    case PartlyRead = 'partly_read';

    /** The file has no column of the games owned. */
    case NoOwnedColumn = 'no_owned_column';

    /** The file owns no game at all: a wishlist exported alone, or an empty file. */
    case NothingOwned = 'nothing_owned';
}
