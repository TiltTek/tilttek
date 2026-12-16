<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application;

use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;

/**
 * The topic of each table's tower: a prefix, then the table's reference, encoded so that it stays one segment, then
 * the generation of the topic once it was renewed. A subscription is given for one generation only: renewing the topic
 * leaves the viewers who lost access with a topic nothing is published to anymore.
 */
final readonly class TowerTopics
{
    public const string PREFIX = 'urn:tilttek:dice-tower:';

    /**
     * @param ?TowerDropRepository $drops the store of the generations; without it, every topic stays at its first
     */
    public function __construct(
        private string $prefix = self::PREFIX,
        private ?TowerDropRepository $drops = null,
    ) {
    }

    /**
     * @param ?int $generation a generation of the topic, or null for its current one
     */
    public function topic(ResourceReference $table, ?int $generation = null): string
    {
        $generation ??= $this->drops?->generation($table) ?? 0;
        $topic = $this->prefix.rawurlencode($table->toString());

        // The first generation keeps the topic the tower had before it could be renewed.
        return 0 === $generation ? $topic : \sprintf('%s/%d', $topic, $generation);
    }
}
