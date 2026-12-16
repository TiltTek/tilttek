<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Domain;

/**
 * The buyer's answer to the new commitment offered when the box of a draw changed between the order and the payment.
 */
enum ReengagementAnswer: string
{
    /** The unit is drawn from the box as it stands, under the new commitment. */
    case Accepted = 'accepted';

    /** The unit is never drawn, and its share of the order is refunded. */
    case Refused = 'refused';
}
