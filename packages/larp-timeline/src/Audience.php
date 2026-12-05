<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * Who may read an entry: everyone, the team, or the holders of 1 to 50 keys — a faction, a guild, a character —, as
 * the application names them. The team reads every entry.
 */
final readonly class Audience
{
    public const int MAX_KEYS = 50;

    /**
     * @param list<string> $keys
     */
    private function __construct(public AudienceKind $kind, public array $keys)
    {
    }

    public static function everyone(): self
    {
        return new self(AudienceKind::Everyone, []);
    }

    public static function team(): self
    {
        return new self(AudienceKind::Team, []);
    }

    /**
     * @throws InvalidLarpTimeline when there are no keys, more than 50, a key twice, or a key out of its shape
     */
    public static function keys(string ...$keys): self
    {
        $keys = array_values($keys);

        if ([] === $keys || \count($keys) > self::MAX_KEYS) {
            throw InvalidLarpTimeline::because(\sprintf('An audience names 1 to %d keys; it names %d.', self::MAX_KEYS, \count($keys)));
        }

        $seen = [];

        foreach ($keys as $key) {
            Text::key($key);

            if (isset($seen[$key])) {
                throw InvalidLarpTimeline::because(\sprintf('An audience names each key once; "%s" is named twice.', $key));
            }

            $seen[$key] = $key;
        }

        return new self(AudienceKind::Keys, $keys);
    }

    /**
     * Whether the viewer may read what this audience reads: the team always, a player when the audience is everyone or
     * when the player holds one of its keys.
     */
    public function admits(Viewer $viewer): bool
    {
        return $viewer->team || match ($this->kind) {
            AudienceKind::Everyone => true,
            AudienceKind::Team => false,
            AudienceKind::Keys => $viewer->holdsAny($this->keys),
        };
    }
}
