<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

use Tilttek\CharacterRetirement\Internal\Identifier;

/**
 * Who reads a memorial: the game master of the campaign, who reads every ending; a member of the campaign, who reads
 * the endings shared with the campaign or the public and their own; or someone outside the campaign, who reads the
 * public endings only.
 *
 * Whether a member is the game master or belongs to the campaign is the application's to know before it builds the
 * viewer.
 */
final readonly class Viewer
{
    private function __construct(public bool $gameMaster, public ?string $member)
    {
    }

    public static function gameMaster(): self
    {
        return new self(true, null);
    }

    /**
     * @throws Exception\InvalidEnding when the member is not an identifier
     */
    public static function member(string $member): self
    {
        return new self(false, Identifier::check($member, 'a member'));
    }

    public static function outsider(): self
    {
        return new self(false, null);
    }

    /**
     * Whether the viewer reads the ending.
     */
    public function sees(Ending $ending): bool
    {
        return match ($ending->visibility) {
            Visibility::Public => true,
            Visibility::Campaign => $this->gameMaster || null !== $this->member,
            Visibility::Private => $this->gameMaster || $ending->owner === $this->member,
        };
    }
}
