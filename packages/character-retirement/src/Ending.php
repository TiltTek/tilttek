<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

use DateTimeImmutable;
use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\Internal\Identifier;
use Tilttek\CharacterRetirement\Internal\Text;

/**
 * The end of a character's story in a campaign: its fate, when and at which session, its cause, the epitaph its owner
 * wrote, who reads it in the memorial, its sheet frozen as it stood, and its return when the character comes back.
 *
 * It is an immutable value checked for its shape, kept at a version. An ending is open until its character comes back;
 * the memorial of a campaign lists its open endings.
 */
final readonly class Ending
{
    /** The longest cause, in characters. */
    public const int MAX_CAUSE = 500;

    /** The longest epitaph, in characters. */
    public const int MAX_EPITAPH = 1_000;

    /**
     * @param string             $id         the ending's identifier
     * @param string             $sheet      the identifier of the character sheet
     * @param string             $owner      the identifier of the member who keeps the sheet
     * @param string             $campaign   the identifier of the campaign where the story ended
     * @param Fate               $fate       retired, died or lost
     * @param DateTimeImmutable  $at         when it ended, in the story's table time
     * @param FrozenSheet        $frozen     the sheet as it stood
     * @param ?string            $cause      what ended it — "Fell at the bridge of Kel" —, 1 to 500 characters
     * @param ?string            $epitaph    what its owner wrote, 1 to 1 000 characters, line breaks allowed
     * @param ?string            $session    the identifier of the session where it ended
     * @param Visibility         $visibility who reads it in the memorial, its owner and the game master by default
     * @param ?DateTimeImmutable $returnedAt when the character came back, not before it ended; null while it has not
     * @param int                $version    its version in the store, 0 for a new one
     *
     * @throws InvalidEnding when a value is out of its shape, or the return comes before the end
     */
    public function __construct(
        public string $id,
        public string $sheet,
        public string $owner,
        public string $campaign,
        public Fate $fate,
        public DateTimeImmutable $at,
        public FrozenSheet $frozen,
        public ?string $cause = null,
        public ?string $epitaph = null,
        public ?string $session = null,
        public Visibility $visibility = Visibility::Private,
        public ?DateTimeImmutable $returnedAt = null,
        public int $version = 0,
    ) {
        Identifier::check($id, 'an ending');
        Identifier::check($sheet, 'a sheet');
        Identifier::check($owner, 'an owner');
        Identifier::check($campaign, 'a campaign');

        if (null !== $cause) {
            Text::prose($cause, self::MAX_CAUSE, 'The cause of an ending');
        }

        if (null !== $epitaph) {
            Text::prose($epitaph, self::MAX_EPITAPH, 'An epitaph');
        }

        if (null !== $session) {
            Identifier::check($session, 'a session');
        }

        if ($returnedAt instanceof DateTimeImmutable && $returnedAt < $at) {
            throw InvalidEnding::because(\sprintf('The character of the ending %s cannot come back before it ended.', $id));
        }

        if ($version < 0) {
            throw InvalidEnding::because('The version of an ending is 0 or more.');
        }
    }

    /**
     * Whether the character has not come back: the ending is in the memorial of its campaign.
     */
    public function isOpen(): bool
    {
        return !$this->returnedAt instanceof DateTimeImmutable;
    }

    /**
     * @throws InvalidEnding when the cause is out of its shape
     */
    public function withCause(?string $cause): self
    {
        return $this->copy(cause: $cause);
    }

    /**
     * @throws InvalidEnding when the epitaph is out of its shape
     */
    public function withEpitaph(?string $epitaph): self
    {
        return $this->copy(epitaph: $epitaph);
    }

    public function withVisibility(Visibility $visibility): self
    {
        return $this->copy(visibility: $visibility);
    }

    /**
     * @throws InvalidEnding when the return comes before the end
     */
    public function withReturn(DateTimeImmutable $returnedAt): self
    {
        return $this->copy(returnedAt: $returnedAt);
    }

    /**
     * @throws InvalidEnding when the version is negative
     */
    public function withVersion(int $version): self
    {
        return $this->copy(version: $version);
    }

    /**
     * @throws InvalidEnding
     */
    private function copy(
        string|false|null $cause = false,
        string|false|null $epitaph = false,
        ?Visibility $visibility = null,
        ?DateTimeImmutable $returnedAt = null,
        ?int $version = null,
    ): self {
        return new self(
            $this->id,
            $this->sheet,
            $this->owner,
            $this->campaign,
            $this->fate,
            $this->at,
            $this->frozen,
            false === $cause ? $this->cause : $cause,
            false === $epitaph ? $this->epitaph : $epitaph,
            $this->session,
            $visibility ?? $this->visibility,
            $returnedAt ?? $this->returnedAt,
            $version ?? $this->version,
        );
    }
}
