<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Exception;

use DomainException;
use Tilttek\Relationships\Relationship;

/**
 * A link the campaign cannot hold: an identifier already taken, a party linked to one of another campaign, a second
 * link where the two parties already have theirs, a campaign that is full, or a party or a link another writer changed
 * since it was read.
 */
final class RelationshipConflict extends DomainException implements RelationshipsExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public static function partyTaken(string $id): self
    {
        return new self(\sprintf('A party "%s" already exists.', $id));
    }

    public static function partyOvertaken(string $id): self
    {
        return new self(\sprintf('The party "%s" was changed by another writer: read it again.', $id));
    }

    public static function relationshipTaken(string $id): self
    {
        return new self(\sprintf('A relationship "%s" already exists.', $id));
    }

    public static function alreadyLinked(Relationship $refused, Relationship $kept): self
    {
        return new self(\sprintf('The parties "%s" and "%s" already have their relationship, "%s".', $refused->from, $refused->to, $kept->id));
    }

    public static function overtaken(string $relationship): self
    {
        return new self(\sprintf('The relationship "%s" was changed or ended by another writer: read it again.', $relationship));
    }
}
