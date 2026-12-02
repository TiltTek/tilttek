<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Application;

use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * A reader as the stores key it: the canonical text of its resource reference, so that two spellings of one reader
 * never hold two readings.
 *
 * @internal
 */
final class Readers
{
    /** The longest reader the stores key, the bound `phil/reading-progress` sets on a reader identifier. */
    public const int MAX_LENGTH = 128;

    private function __construct()
    {
    }

    /**
     * @throws InvalidReadingQuest when the reader is not a resource reference such as `member:44` of at most 128 bytes
     */
    public static function reference(string $reader): string
    {
        try {
            $reference = ResourceReference::fromString($reader)->toString();
        } catch (InvalidResource $invalidResource) {
            throw InvalidReadingQuest::because(\sprintf('The reader "%s" is not a resource reference such as "member:44".', $reader), $invalidResource);
        }

        if (\strlen($reference) > self::MAX_LENGTH) {
            throw InvalidReadingQuest::because(\sprintf('A reader is at most %d bytes long.', self::MAX_LENGTH));
        }

        return $reference;
    }
}
