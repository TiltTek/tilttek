<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Domain\Exception;

use DomainException;
use Throwable;

/**
 * A draw that cannot be committed, revealed, entered or offered again: it was never committed, it was revealed or
 * refused already, its box changed since its commitment was shown, a new commitment awaits the buyer's answer or none
 * does, it changed since it was read, its unit cannot be refunded, its line or its option is not one to draw here, or
 * the dice entered do not match it.
 */
final class LootDrawRefused extends DomainException
{
    public static function notCommitted(string $order, string $line, string $option, int $unit): self
    {
        return new self(\sprintf('The draw of unit %d of option %s on line %s of order %s was never committed: commit the draws of an order when it is placed.', $unit, $option, $line, $order));
    }

    public static function alreadyRevealed(string $id): self
    {
        return new self(\sprintf('The draw %s was revealed already; a draw is made once.', $id));
    }

    public static function boxChanged(string $id): self
    {
        return new self(\sprintf('The box of the draw %s changed since its commitment was shown to the buyer; it is drawn only from the box the buyer paid for, or from the box as it stands once the buyer accepts the new commitment offered.', $id));
    }

    public static function awaitsAnswer(string $id): self
    {
        return new self(\sprintf("The draw %s awaits the buyer's answer to the new commitment offered since its box changed: accepted, it is drawn; refused, it is refunded.", $id));
    }

    public static function noOffer(string $id): self
    {
        return new self(\sprintf('No new commitment of the draw %s awaits an answer.', $id));
    }

    public static function changedMeanwhile(string $id, ?Throwable $previous = null): self
    {
        return new self(\sprintf('The draw %s changed since it was read: it was answered, offered or drawn meanwhile.', $id), previous: $previous);
    }

    public static function refusedByBuyer(string $id): self
    {
        return new self(\sprintf('The buyer refused the new commitment of the draw %s; it is never drawn.', $id));
    }

    public static function seedReused(string $id): self
    {
        return new self(\sprintf('A new commitment of the draw %s needs a seed it never used.', $id));
    }

    public static function notRefundable(string $order, string $amount): self
    {
        return new self(\sprintf('No completed payment of the order %s has %s left to refund.', $order, $amount));
    }

    public static function unknownDraw(string $id): self
    {
        return new self(\sprintf('No draw has the identifier %s.', $id));
    }

    public static function unknownLine(string $order, string $line): self
    {
        return new self(\sprintf('The order %s has no line %s.', $order, $line));
    }

    public static function notToDraw(string $line, string $option): self
    {
        return new self(\sprintf('The option %s of line %s is not a box left to draw.', $option, $line));
    }

    public static function unitCount(string $line, int $quantity, int $given): self
    {
        return new self(\sprintf('The line %s sells %d units; %d codes were given, one per unit.', $line, $quantity, $given));
    }

    public static function noEntries(string $line, string $option, string $reason): self
    {
        return new self(\sprintf('The option %s of line %s has no list to draw a text from: %s', $option, $line, $reason));
    }
}
