<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use DateTimeImmutable;
use Generator;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Exception\RelationshipNotFound;

/**
 * The links between the characters and NPCs of a campaign: how they begin, how their attitude changes, and the graph
 * around one party, or of the whole campaign, as a reader may see it.
 */
final readonly class Relationships
{
    /** Links followed away from the root at most: past three, a graph says more of the campaign than of the party. */
    public const int MAX_DEPTH = 3;

    /** Parties in the graph around one party at most; the graph of a campaign may hold them all. */
    public const int MAX_PARTIES = 200;

    /** Parties in one campaign at most, which bounds the links of a party too. */
    public const int MAX_CAMPAIGN_PARTIES = 2_000;

    public function __construct(private RelationshipStoreInterface $store)
    {
    }

    /**
     * @throws RelationshipConflict when a party already has the identifier, or the campaign is full
     */
    public function addParty(Party $party): Party
    {
        if ($this->store->party($party->id) instanceof Party) {
            throw RelationshipConflict::partyTaken($party->id);
        }

        if ($this->store->countParties($party->campaign) >= self::MAX_CAMPAIGN_PARTIES) {
            throw RelationshipConflict::because(\sprintf('A campaign holds %d parties at most.', self::MAX_CAMPAIGN_PARTIES));
        }

        return $this->store->addParty($party);
    }

    /**
     * Renames the party, or changes the secrets that hide it; it stays in its campaign. The party given replaces the one
     * kept, whole, and carries the version it was read at: a page that edits a party sends that version back with the rest.
     *
     * @return Party the party at its next version
     *
     * @throws PartyNotFound        when no party has the identifier
     * @throws RelationshipConflict when the party would move to another campaign, or another writer changed it since it
     *                              was read: nothing is kept
     */
    public function updateParty(Party $party): Party
    {
        if ($this->party($party->id)->campaign !== $party->campaign) {
            throw RelationshipConflict::because(\sprintf('The party "%s" stays in its campaign.', $party->id));
        }

        return $this->store->saveParty($party);
    }

    /**
     * @throws PartyNotFound when no party has the identifier
     */
    public function party(string $id): Party
    {
        return $this->store->party($id) ?? throw PartyNotFound::withId($id);
    }

    /**
     * Erases the party with every link it has, so that no link is left with a missing end.
     *
     * @return list<Relationship> the links erased with it
     *
     * @throws PartyNotFound when no party has the identifier
     */
    public function removeParty(string $id): array
    {
        $this->party($id);

        return $this->store->deleteParty($id);
    }

    /**
     * Begins a link. Two parties hold either one mutual link, or one one-way link each way round: what each feels
     * toward the other is then never ambiguous.
     *
     * @param list<string> $secrets the secrets a reader must know to see the link, beyond those of its two ends
     *
     * @throws InvalidRelationship  when a value is out of its shape
     * @throws PartyNotFound        when an end does not exist
     * @throws RelationshipConflict when the identifier is taken, the ends are of two campaigns, or they already have
     *                              their link
     */
    public function link(string $id, string $from, string $to, Direction $direction, Change $first, array $secrets = []): Relationship
    {
        if ($this->store->relationship($id) instanceof Relationship) {
            throw RelationshipConflict::relationshipTaken($id);
        }

        $fromParty = $this->party($from);
        $toParty = $this->party($to);

        if ($fromParty->campaign !== $toParty->campaign) {
            throw RelationshipConflict::because('A relationship joins two parties of the same campaign.');
        }

        $relationship = Relationship::begin($id, $fromParty->campaign, $from, $to, $direction, $first, $secrets);

        foreach ($this->store->relationshipsBetween($from, $to) as $existing) {
            if ($relationship->excludes($existing)) {
                throw RelationshipConflict::alreadyLinked($relationship, $existing);
            }
        }

        $this->store->addRelationship($relationship);

        return $relationship;
    }

    /**
     * @throws RelationshipNotFound when no relationship has the identifier
     */
    public function relationship(string $id): Relationship
    {
        return $this->store->relationship($id) ?? throw RelationshipNotFound::withId($id);
    }

    /**
     * Every link of the party, as the game master sees them; none when no party has the identifier.
     *
     * @return list<Relationship>
     */
    public function relationshipsOf(string $party): array
    {
        return $this->store->relationshipsOf($party);
    }

    /**
     * Writes down a new attitude of the link; the history keeps the ones before it.
     *
     * @throws RelationshipNotFound when no relationship has the identifier
     * @throws InvalidRelationship  when the change is dated before the last one, or the history is full
     * @throws RelationshipConflict when another writer changed or ended the link meanwhile: nothing is kept
     */
    public function change(string $id, Change $change): Relationship
    {
        $relationship = $this->relationship($id)->changed($change);
        $this->store->saveRelationship($relationship);

        return $relationship;
    }

    /**
     * Replaces the secrets that hide the link, beyond those of its two ends: hides a link everyone knew, shows one again, or
     * forgets a secret erased from tilttek/player-knowledge. Its history stays.
     *
     * @param list<string> $secrets the secrets the link has from now on; none leaves only those of its two ends
     * @param list<string> $read    the secrets the link had when it was read, in any order: a page that edits them sends
     *                              them back
     *
     * @throws RelationshipNotFound when no relationship has the identifier
     * @throws InvalidRelationship  when a secret is out of its shape, or there are more than sixteen
     * @throws RelationshipConflict when another writer changed the secrets since they were read, or ended the link: nothing
     *                              is kept
     */
    public function replaceSecrets(string $id, array $secrets, array $read): Relationship
    {
        $relationship = $this->relationship($id);

        if ([] !== array_diff($relationship->secrets, $read) || [] !== array_diff($read, $relationship->secrets)) {
            throw RelationshipConflict::overtaken($id);
        }

        return $this->store->saveSecrets($relationship, $secrets);
    }

    /**
     * Ends the link and erases its history; the two parties stay. The link returned is the one erased, with a change
     * another writer kept just before.
     *
     * @throws RelationshipNotFound when no relationship has the identifier
     */
    public function unlink(string $id): Relationship
    {
        return $this->store->deleteRelationship($id) ?? throw RelationshipNotFound::withId($id);
    }

    /**
     * What $from feels toward $to, now or at a moment: what an NPC reads before it greets someone. Null when no link
     * says it.
     */
    public function attitude(string $from, string $to, ?DateTimeImmutable $at = null): ?Attitude
    {
        foreach ($this->store->relationshipsBetween($from, $to) as $relationship) {
            if ($relationship->isFeltBy($from, $to)) {
                return $at instanceof DateTimeImmutable ? $relationship->attitudeAt($at) : $relationship->attitude();
            }
        }

        return null;
    }

    /**
     * The graph around a party, as the reader whose snapshot is given may see it: a party is reached only when the
     * reader sees it, a link only when they see both its ends and the link itself, so that a hidden party never shows,
     * not even as a gap a path goes around. Given a moment, the links show as they were then, those begun later left
     * out.
     *
     * @param int $depth how many links away from the root to follow, 1 to 3
     *
     * @throws PartyNotFound       when no party has the identifier, or the reader may not see it
     * @throws InvalidRelationship when the depth or the limit is out of its bounds
     */
    public function explore(
        string $root,
        KnowledgeSnapshot $snapshot,
        int $depth = 1,
        ?DateTimeImmutable $at = null,
        int $maxParties = 100,
    ): Graph {
        if ($depth < 1 || $depth > self::MAX_DEPTH) {
            throw InvalidRelationship::because(\sprintf('An exploration follows 1 to %d links, not %d.', self::MAX_DEPTH, $depth));
        }

        $this->checkLimit($maxParties, self::MAX_PARTIES);
        $visibility = new Visibility($snapshot);
        $rootParty = $this->store->party($root);

        if (!$rootParty instanceof Party || !$visibility->sees($rootParty)) {
            throw PartyNotFound::withId($root);
        }

        $parties = [$rootParty];
        $distances = [$rootParty->id => 0];
        $known = [$rootParty->id => $rootParty];
        $edges = [];
        $truncated = false;
        $level = [$rootParty];

        // One level at a time, each read from the store at once: a graph costs a few reads, not one for each party.
        for ($distance = 0; [] !== $level; ++$distance) {
            $links = $this->linksByParty($level);

            if ($distance < $depth) {
                $known += $this->otherEnds($links, $known);
            }

            $reached = [];

            foreach ($this->steps($level, $links, $known, $visibility, $at) as [$other, $edge]) {
                if (isset($edges[$edge->relationship->id])) {
                    continue;
                }

                if (!isset($distances[$other->id])) {
                    if ($distance === $depth) {
                        continue;
                    }

                    if (\count($parties) === $maxParties) {
                        $truncated = true;

                        continue;
                    }

                    $parties[] = $other;
                    $reached[] = $other;
                    $distances[$other->id] = $distance + 1;
                }

                $edges[$edge->relationship->id] = $edge;
            }

            $level = $reached;
        }

        return new Graph($rootParty, $parties, $distances, array_values($edges), $truncated);
    }

    /**
     * The graph of every link of the snapshot's campaign, with no party to start from, as the reader may see it: the same
     * parties and links are hidden as in {@see explore()}. A party no visible link touches is left out, whether it has
     * none or only hidden ones. Given a moment, the links show as they were then, those begun later left out.
     *
     * Past the limit, the parties with the most visible links are kept, and the links between them.
     *
     * @param int $maxParties 1 to 2,000, a whole campaign
     *
     * @throws InvalidRelationship when the limit is out of its bounds
     */
    public function exploreCampaign(KnowledgeSnapshot $snapshot, ?DateTimeImmutable $at = null, int $maxParties = self::MAX_PARTIES): Graph
    {
        $this->checkLimit($maxParties, self::MAX_CAMPAIGN_PARTIES);
        $visibility = new Visibility($snapshot);
        $seen = [];

        foreach ($this->store->parties($snapshot->campaign) as $party) {
            if ($visibility->sees($party)) {
                $seen[$party->id] = $party;
            }
        }

        $edges = [];
        $links = array_fill_keys(array_keys($seen), 0);

        foreach ([] === $seen ? [] : $this->store->relationships($snapshot->campaign) as $relationship) {
            $from = $seen[$relationship->from] ?? null;
            $to = $seen[$relationship->to] ?? null;
            $attitude = $from instanceof Party && $to instanceof Party ? $this->attitudeSeen($relationship, $from, $to, $visibility, $at) : null;

            if ($attitude instanceof Attitude) {
                $edges[] = new Edge($relationship, $attitude);
                ++$links[$relationship->from];
                ++$links[$relationship->to];
            }
        }

        // The sort is stable: parties with as many links stay in the order they were first kept.
        $links = array_filter($links, static fn (int $count): bool => $count > 0);
        arsort($links);
        $kept = \array_slice($links, 0, $maxParties, true);

        return new Graph(
            null,
            array_values(array_intersect_key($seen, $kept)),
            [],
            array_values(array_filter(
                $edges,
                static fn (Edge $edge): bool => isset($kept[$edge->relationship->from], $kept[$edge->relationship->to]),
            )),
            \count($links) > $maxParties,
        );
    }

    /**
     * The links the reader may follow from each party of a level, in its order, each with the party it leads to; a link
     * between two parties of the level comes once from each.
     *
     * @param non-empty-list<Party>             $level
     * @param array<string, list<Relationship>> $links
     * @param array<string, Party>              $known
     *
     * @return Generator<int, array{Party, Edge}>
     */
    private function steps(array $level, array $links, array $known, Visibility $visibility, ?DateTimeImmutable $at): Generator
    {
        foreach ($level as $party) {
            foreach ($links[$party->id] ?? [] as $relationship) {
                $other = $known[$relationship->from === $party->id ? $relationship->to : $relationship->from] ?? null;
                $attitude = $other instanceof Party ? $this->attitudeSeen($relationship, $party, $other, $visibility, $at) : null;

                if ($other instanceof Party && $attitude instanceof Attitude) {
                    yield [$other, new Edge($relationship, $attitude)];
                }
            }
        }
    }

    /**
     * The links of each party given, by its identifier, in the order they were first kept.
     *
     * @param non-empty-list<Party> $parties
     *
     * @return array<string, list<Relationship>>
     */
    private function linksByParty(array $parties): array
    {
        $links = [];

        foreach ($parties as $party) {
            $links[$party->id] = [];
        }

        foreach ($this->store->relationshipsOf(...array_keys($links)) as $relationship) {
            foreach ([$relationship->from, $relationship->to] as $end) {
                if (isset($links[$end])) {
                    $links[$end][] = $relationship;
                }
            }
        }

        return $links;
    }

    /**
     * The parties at the ends of the links that are not known yet, by identifier.
     *
     * @param array<string, list<Relationship>> $links
     * @param array<string, Party>              $known
     *
     * @return array<string, Party>
     */
    private function otherEnds(array $links, array $known): array
    {
        $ends = [];

        foreach ($links as $ofParty) {
            foreach ($ofParty as $relationship) {
                $ends[] = $relationship->from;
                $ends[] = $relationship->to;
            }
        }

        $missing = array_values(array_diff(array_unique($ends), array_keys($known)));

        return [] === $missing ? [] : $this->store->partiesById($missing);
    }

    /**
     * @throws InvalidRelationship when the limit is out of its bounds
     */
    private function checkLimit(int $maxParties, int $most): void
    {
        if ($maxParties < 1 || $maxParties > $most) {
            throw InvalidRelationship::because(\sprintf('A graph holds 1 to %d parties, not %d.', $most, $maxParties));
        }
    }

    /**
     * The attitude of a link followed from $party to $other, at the moment, when the reader sees the other party and
     * the link, and the link existed then; null otherwise.
     */
    private function attitudeSeen(Relationship $relationship, Party $party, Party $other, Visibility $visibility, ?DateTimeImmutable $at): ?Attitude
    {
        $ends = $relationship->from === $party->id ? [$party, $other] : [$other, $party];

        if (!$visibility->sees($other) || !$visibility->seesRelationship($relationship, ...$ends)) {
            return null;
        }

        return $at instanceof DateTimeImmutable ? $relationship->attitudeAt($at) : $relationship->attitude();
    }
}
