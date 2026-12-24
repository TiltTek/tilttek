<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Phil\Resource\ResourceReference;

/**
 * The topic of a table's soundboard on the hub: the prefix, then the table's reference, encoded so that no reference
 * reaches into the topic of another.
 */
final readonly class SoundboardTopics
{
    public const string PREFIX = 'urn:tilttek:soundboard:';

    public function __construct(private string $prefix = self::PREFIX)
    {
    }

    public function topic(ResourceReference $table): string
    {
        return $this->prefix.rawurlencode($table->toString());
    }
}
