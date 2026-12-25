<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;

/**
 * A store another writer reaches first: what is given to {@see before()} runs once, on the store itself, just before the
 * next call of that method. It counts the calls too, and keeps the identifiers asked together.
 */
final class InterruptedStore implements RelationshipStoreInterface
{
    /** @var array<string, int> */
    public array $calls = [];

    /** @var list<list<string>> */
    public array $asked = [];

    /** @var array<string, Closure(RelationshipStoreInterface): mixed> */
    private array $writers = [];

    public function __construct(private readonly RelationshipStoreInterface $store)
    {
    }

    /**
     * @param Closure(RelationshipStoreInterface): mixed $writer
     */
    public function before(string $method, Closure $writer): void
    {
        $this->writers[$method] = $writer;
    }

    #[Override]
    public function party(string $id): ?Party
    {
        return $this->reached(__FUNCTION__)->party($id);
    }

    #[Override]
    public function partiesById(array $ids): array
    {
        $this->asked[] = $ids;

        return $this->reached(__FUNCTION__)->partiesById($ids);
    }

    #[Override]
    public function parties(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->parties($campaign);
    }

    #[Override]
    public function countParties(string $campaign): int
    {
        return $this->reached(__FUNCTION__)->countParties($campaign);
    }

    #[Override]
    public function addParty(Party $party): Party
    {
        return $this->reached(__FUNCTION__)->addParty($party);
    }

    #[Override]
    public function saveParty(Party $party): Party
    {
        return $this->reached(__FUNCTION__)->saveParty($party);
    }

    #[Override]
    public function deleteParty(string $id): array
    {
        return $this->reached(__FUNCTION__)->deleteParty($id);
    }

    #[Override]
    public function relationship(string $id): ?Relationship
    {
        return $this->reached(__FUNCTION__)->relationship($id);
    }

    #[Override]
    public function relationships(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->relationships($campaign);
    }

    #[Override]
    public function relationshipsOf(string ...$parties): array
    {
        return $this->reached(__FUNCTION__)->relationshipsOf(...$parties);
    }

    #[Override]
    public function relationshipsBetween(string $one, string $other): array
    {
        return $this->reached(__FUNCTION__)->relationshipsBetween($one, $other);
    }

    #[Override]
    public function addRelationship(Relationship $relationship): void
    {
        $this->reached(__FUNCTION__)->addRelationship($relationship);
    }

    #[Override]
    public function saveRelationship(Relationship $relationship): void
    {
        $this->reached(__FUNCTION__)->saveRelationship($relationship);
    }

    #[Override]
    public function saveSecrets(Relationship $read, array $secrets): Relationship
    {
        return $this->reached(__FUNCTION__)->saveSecrets($read, $secrets);
    }

    #[Override]
    public function deleteRelationship(string $id): ?Relationship
    {
        return $this->reached(__FUNCTION__)->deleteRelationship($id);
    }

    private function reached(string $method): RelationshipStoreInterface
    {
        $this->calls[$method] = ($this->calls[$method] ?? 0) + 1;
        $writer = $this->writers[$method] ?? null;
        unset($this->writers[$method]);

        if ($writer instanceof Closure) {
            $writer($this->store);
        }

        return $this->store;
    }
}
