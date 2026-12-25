<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Contract;

use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;

/**
 * Keeps the parties of every campaign and the links between them. The service checks every rule before it writes; the
 * store refuses again what another writer may have changed since, so that no link loses a change, an end, or its place
 * between two parties, and no secret is lost to a page read before it was added.
 */
interface RelationshipStoreInterface
{
    /** The party, or null when none has the identifier. */
    public function party(string $id): ?Party;

    /**
     * The parties of those identifiers, by identifier, in any order; an identifier no party has is left out.
     *
     * @param list<string> $ids
     *
     * @return array<string, Party>
     */
    public function partiesById(array $ids): array;

    /**
     * The parties of the campaign, in the order they were first kept.
     *
     * @return list<Party>
     */
    public function parties(string $campaign): array;

    public function countParties(string $campaign): int;

    /**
     * Keeps a new party at version 1, whatever the version given, and returns it.
     *
     * @throws RelationshipConflict when the identifier is taken, in any campaign; nothing is kept
     */
    public function addParty(Party $party): Party;

    /**
     * Replaces the party of its identifier, in its place, at the next version, and returns it.
     *
     * @throws PartyNotFound        when no party of its campaign has the identifier; nothing is kept
     * @throws RelationshipConflict when the party kept is at another version than the one given; nothing is kept
     */
    public function saveParty(Party $party): Party;

    /**
     * Erases the party with every link it has, all or none, and returns those links in the order they were first kept.
     * An identifier no party has erases nothing.
     *
     * @return list<Relationship>
     */
    public function deleteParty(string $id): array;

    /** The link, or null when none has the identifier. */
    public function relationship(string $id): ?Relationship;

    /**
     * Every link of the campaign, in the order they were first kept.
     *
     * @return list<Relationship>
     */
    public function relationships(string $campaign): array;

    /**
     * The links with one of the parties at either end, each once, in the order they were first kept.
     *
     * @return list<Relationship>
     */
    public function relationshipsOf(string ...$parties): array;

    /**
     * The links between the two parties, either way round, in the order they were first kept: two at most.
     *
     * @return list<Relationship>
     */
    public function relationshipsBetween(string $one, string $other): array;

    /**
     * Keeps a new link.
     *
     * @throws RelationshipConflict when the identifier is taken, or a link kept excludes this one, as
     *                              {@see Relationship::excludes()} says; nothing is kept
     * @throws PartyNotFound        when one of its ends is not a party kept in its campaign, or no longer; nothing is kept
     */
    public function addRelationship(Relationship $relationship): void;

    /**
     * Replaces the link of its identifier, in its place.
     *
     * @throws RelationshipConflict when the link does not follow the one kept, as {@see Relationship::follows()} says, or
     *                              none is kept any more; nothing is kept
     */
    public function saveRelationship(Relationship $relationship): void;

    /**
     * Replaces the secrets of the link, in its place, and returns the link as it is then kept. A change written since the
     * link was read stays in its history.
     *
     * @param Relationship $read    the link as it was read, with the secrets to replace
     * @param list<string> $secrets
     *
     * @throws RelationshipConflict when the link kept is not the one read, as {@see Relationship::isSameLinkAs()} says, or
     *                              none is kept any more; nothing is kept
     */
    public function saveSecrets(Relationship $read, array $secrets): Relationship;

    /** Erases the link and its history, and returns the link as it was erased; null when none has the identifier. */
    public function deleteRelationship(string $id): ?Relationship;
}
