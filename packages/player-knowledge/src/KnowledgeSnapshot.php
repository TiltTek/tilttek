<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use DateTimeImmutable;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;

/**
 * What one perspective knows of a campaign, read once: a page asks it of every entry it shows — a summary, a search
 * result, a notification — without reading the store again, so that a title revealed to one character never shows to
 * another.
 */
final readonly class KnowledgeSnapshot
{
    /** The most secrets one entry may require at once. */
    public const int MAX_REQUIRED = 64;

    /**
     * @param array<string, DateTimeImmutable|null> $known when each secret known was first revealed to the perspective, by
     *                                                     secret; null for the game master, who knew it all along
     */
    public function __construct(public string $campaign, public bool $everything, private array $known)
    {
    }

    /** Whether the secret is known; the game master knows them all. */
    public function knows(string $secret): bool
    {
        return $this->everything || \array_key_exists($secret, $this->known);
    }

    /**
     * Whether every secret is known: an entry that names several shows only when all are.
     *
     * @param list<string> $secrets
     *
     * @throws InvalidKnowledge when more than 64 secrets are asked at once
     */
    public function knowsAll(array $secrets): bool
    {
        if (\count($secrets) > self::MAX_REQUIRED) {
            throw InvalidKnowledge::because(\sprintf('An entry requires %d secrets at most.', self::MAX_REQUIRED));
        }

        return array_all($secrets, fn (string $secret): bool => $this->knows($secret));
    }

    /** When the secret was first revealed to the perspective; null when it is not known, and for the game master. */
    public function since(string $secret): ?DateTimeImmutable
    {
        return $this->known[$secret] ?? null;
    }

    /**
     * The secrets known, each once: those revealed to the perspective, or every secret of the campaign for the game
     * master.
     *
     * @return list<string>
     */
    public function secrets(): array
    {
        return array_keys($this->known);
    }

    /**
     * The entries whose secrets are all known, in their order; an entry that requires none always shows.
     *
     * @template T
     *
     * @param iterable<T>               $entries
     * @param callable(T): list<string> $secretsOf the secrets an entry requires
     *
     * @return list<T>
     *
     * @throws InvalidKnowledge when an entry requires more than 64 secrets
     */
    public function filter(iterable $entries, callable $secretsOf): array
    {
        $shown = [];

        foreach ($entries as $entry) {
            if ($this->knowsAll($secretsOf($entry))) {
                $shown[] = $entry;
            }
        }

        return $shown;
    }
}
