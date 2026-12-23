<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Discord;

use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\TableDetails;

/**
 * The tags of one Discord forum channel, by what they mean: a tag per game system, online or in person, beginners
 * welcome, and each format. Discord names a tag by its snowflake ID; a meaning without a tag applies none.
 */
final readonly class ForumTags
{
    /** The most tags Discord applies to one forum post. */
    public const int MAX_APPLIED = 5;

    private const string SNOWFLAKE = '/^\d{17,20}$/D';

    /**
     * @param array<string, string> $systems keys of tilttek/rpg-systems to the ID of their tag
     *
     * @throws InvalidPost when an ID is not a snowflake
     */
    public function __construct(
        public array $systems = [],
        public ?string $online = null,
        public ?string $inPerson = null,
        public ?string $beginners = null,
        public ?string $oneShot = null,
        public ?string $campaign = null,
    ) {
        foreach ([...$systems, $online, $inPerson, $beginners, $oneShot, $campaign] as $id) {
            if (null !== $id && 1 !== preg_match(self::SNOWFLAKE, $id)) {
                throw InvalidPost::because(\sprintf('A Discord tag is named by its snowflake ID, 17 to 20 digits; "%s" is not one.', $id));
            }
        }
    }

    /**
     * The tags a post gets, each once and at most {@see self::MAX_APPLIED}: its first system, its place, beginners and
     * its format come before its other systems, so that a post of many systems still shows where it plays.
     *
     * @return list<string>
     */
    public function for(TableDetails $details, bool $online): array
    {
        $systems = array_map(fn (string $system): ?string => $this->systems[$system] ?? null, $details->systems);
        $tags = [
            array_shift($systems),
            $online ? $this->online : $this->inPerson,
            $details->forBeginners ? $this->beginners : null,
            match ($details->format) {
                GameFormat::OneShot => $this->oneShot,
                GameFormat::Campaign => $this->campaign,
                null => null,
            },
            ...$systems,
        ];

        return \array_slice(array_unique(array_filter($tags, static fn (?string $tag): bool => null !== $tag)), 0, self::MAX_APPLIED);
    }
}
