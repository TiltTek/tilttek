<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\Relationships\Exception\InvalidRelationship;

/**
 * What one reader may see of the links, read from what their perspective knows in tilttek/player-knowledge.
 *
 * A link is visible at the most restricted level of its two ends: the reader must know every secret of both parties,
 * and those of the link itself. A rival known to all is still hidden when the other end is the spy nobody unmasked.
 */
final readonly class Visibility
{
    public function __construct(public KnowledgeSnapshot $snapshot)
    {
    }

    public function sees(Party $party): bool
    {
        return $party->campaign === $this->snapshot->campaign && $this->snapshot->knowsAll($party->secrets);
    }

    /**
     * @throws InvalidRelationship when the parties are not the two ends of the link
     */
    public function seesRelationship(Relationship $relationship, Party $from, Party $to): bool
    {
        return $relationship->campaign === $this->snapshot->campaign
            && $this->snapshot->knowsAll(self::secretsOf($relationship, $from, $to));
    }

    /**
     * Every secret a reader must know to see the link: those of its two ends and its own, each once.
     *
     * @return list<string>
     *
     * @throws InvalidRelationship when the parties are not the two ends of the link
     */
    public static function secretsOf(Relationship $relationship, Party $from, Party $to): array
    {
        if ($from->id !== $relationship->from || $to->id !== $relationship->to) {
            throw InvalidRelationship::because(\sprintf('The parties given are not the two ends of the relationship "%s".', $relationship->id));
        }

        return array_values(array_unique([...$from->secrets, ...$to->secrets, ...$relationship->secrets]));
    }
}
