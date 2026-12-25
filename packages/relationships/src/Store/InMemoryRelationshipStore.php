<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Store;

use Override;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;

/**
 * The parties and their links in memory, for tests: they last as long as the object.
 */
final class InMemoryRelationshipStore implements RelationshipStoreInterface
{
    /** @var array<string, Party> by identifier, in the order first kept */
    private array $parties = [];

    /** @var array<string, Relationship> by identifier, in the order first kept */
    private array $relationships = [];

    #[Override]
    public function party(string $id): ?Party
    {
        return $this->parties[$id] ?? null;
    }

    #[Override]
    public function partiesById(array $ids): array
    {
        return array_intersect_key($this->parties, array_fill_keys($ids, true));
    }

    #[Override]
    public function parties(string $campaign): array
    {
        return array_values(array_filter($this->parties, static fn (Party $party): bool => $party->campaign === $campaign));
    }

    #[Override]
    public function countParties(string $campaign): int
    {
        return \count($this->parties($campaign));
    }

    #[Override]
    public function addParty(Party $party): Party
    {
        if (isset($this->parties[$party->id])) {
            throw RelationshipConflict::partyTaken($party->id);
        }

        return $this->parties[$party->id] = $party->with(version: 1);
    }

    #[Override]
    public function saveParty(Party $party): Party
    {
        if ($this->kept($party->id, $party->campaign)->version !== $party->version) {
            throw RelationshipConflict::partyOvertaken($party->id);
        }

        return $this->parties[$party->id] = $party->with(version: $party->version + 1);
    }

    #[Override]
    public function deleteParty(string $id): array
    {
        $links = $this->relationshipsOf($id);

        foreach ($links as $link) {
            unset($this->relationships[$link->id]);
        }

        unset($this->parties[$id]);

        return $links;
    }

    #[Override]
    public function relationship(string $id): ?Relationship
    {
        return $this->relationships[$id] ?? null;
    }

    #[Override]
    public function relationships(string $campaign): array
    {
        return array_values(array_filter($this->relationships, static fn (Relationship $relationship): bool => $relationship->campaign === $campaign));
    }

    #[Override]
    public function relationshipsOf(string ...$parties): array
    {
        $ends = array_fill_keys($parties, true);

        return array_values(array_filter(
            $this->relationships,
            static fn (Relationship $relationship): bool => isset($ends[$relationship->from]) || isset($ends[$relationship->to]),
        ));
    }

    #[Override]
    public function relationshipsBetween(string $one, string $other): array
    {
        return array_values(array_filter(
            $this->relationships,
            static fn (Relationship $relationship): bool => $relationship->otherEnd($one) === $other,
        ));
    }

    #[Override]
    public function addRelationship(Relationship $relationship): void
    {
        if (isset($this->relationships[$relationship->id])) {
            throw RelationshipConflict::relationshipTaken($relationship->id);
        }

        foreach ([$relationship->from, $relationship->to] as $end) {
            $this->kept($end, $relationship->campaign);
        }

        foreach ($this->relationshipsBetween($relationship->from, $relationship->to) as $kept) {
            if ($relationship->excludes($kept)) {
                throw RelationshipConflict::alreadyLinked($relationship, $kept);
            }
        }

        $this->relationships[$relationship->id] = $relationship;
    }

    #[Override]
    public function saveRelationship(Relationship $relationship): void
    {
        $kept = $this->relationships[$relationship->id] ?? null;

        if (!$kept instanceof Relationship || !$relationship->follows($kept)) {
            throw RelationshipConflict::overtaken($relationship->id);
        }

        $this->relationships[$relationship->id] = $relationship;
    }

    #[Override]
    public function saveSecrets(Relationship $read, array $secrets): Relationship
    {
        $kept = $this->relationships[$read->id] ?? null;

        if (!$kept instanceof Relationship || !$kept->isSameLinkAs($read)) {
            throw RelationshipConflict::overtaken($read->id);
        }

        return $this->relationships[$read->id] = $kept->withSecrets($secrets);
    }

    #[Override]
    public function deleteRelationship(string $id): ?Relationship
    {
        $erased = $this->relationship($id);
        unset($this->relationships[$id]);

        return $erased;
    }

    /**
     * @throws PartyNotFound when no party of the campaign has the identifier
     */
    private function kept(string $id, string $campaign): Party
    {
        $party = $this->parties[$id] ?? null;

        return $party?->campaign === $campaign ? $party : throw PartyNotFound::withId($id);
    }
}
