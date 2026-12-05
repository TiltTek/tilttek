<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * Who reads the timeline: the organising team, which reads every entry at any time, or a player with the keys they
 * hold — their faction, their guild, their character —, who reads what is for everyone or for one of their keys, once
 * it is revealed.
 */
final readonly class Viewer
{
    public const int MAX_KEYS = 200;

    /**
     * @param array<string, string> $keys each key by itself
     */
    private function __construct(public bool $team, private array $keys)
    {
    }

    public static function team(): self
    {
        return new self(true, []);
    }

    /**
     * @throws InvalidLarpTimeline when there are more than 200 keys, or a key out of its shape
     */
    public static function player(string ...$keys): self
    {
        if (\count($keys) > self::MAX_KEYS) {
            throw InvalidLarpTimeline::because(\sprintf('A player holds at most %d keys; this one holds %d.', self::MAX_KEYS, \count($keys)));
        }

        $held = [];

        foreach ($keys as $key) {
            $held[$key] = Text::key($key);
        }

        return new self(false, $held);
    }

    /**
     * The keys the player holds, each once.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_values($this->keys);
    }

    /**
     * @param list<string> $keys
     */
    public function holdsAny(array $keys): bool
    {
        return array_any($keys, fn (string $key): bool => isset($this->keys[$key]));
    }
}
