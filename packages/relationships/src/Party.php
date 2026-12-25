<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Internal\Guard;

/**
 * One end of a link: a character or an NPC of a campaign, with the secrets a reader must know to see it at all — the
 * spy nobody has unmasked yet, the duke who is really a ghoul. A party is kept at a version, raised at each save, so that a
 * page opened before a secret was added never saves over it.
 */
final readonly class Party
{
    public const int MAX_NAME_BYTES = 255;

    /** @var list<string> */
    public array $secrets;

    /**
     * @param list<string> $secrets the secrets of tilttek/player-knowledge a reader must all know to see the party
     * @param int          $version 0 for a party not kept yet; the store gives the others
     *
     * @throws InvalidRelationship when a value is out of its shape, or the version is negative
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public PartyKind $kind,
        public string $name,
        array $secrets = [],
        public int $version = 0,
    ) {
        Guard::identifier($id, 'a party');
        Guard::identifier($campaign, 'a campaign');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of a party');
        $this->secrets = Guard::secrets($secrets, 'A party');

        if ($version < 0) {
            throw InvalidRelationship::because('The version of a party is 0 or more.');
        }
    }

    /**
     * @param list<string> $secrets
     *
     * @throws InvalidRelationship when a value is out of its shape
     */
    public static function character(string $id, string $campaign, string $name, array $secrets = []): self
    {
        return new self($id, $campaign, PartyKind::Character, $name, $secrets);
    }

    /**
     * @param list<string> $secrets
     *
     * @throws InvalidRelationship when a value is out of its shape
     */
    public static function npc(string $id, string $campaign, string $name, array $secrets = []): self
    {
        return new self($id, $campaign, PartyKind::NonPlayerCharacter, $name, $secrets);
    }

    /**
     * A copy with the values given changed, at the same version unless one is given.
     *
     * @param list<string>|null $secrets all of them, in place of those of the party; an empty list shows it to everyone
     *
     * @throws InvalidRelationship when a value is out of its shape
     */
    public function with(?string $name = null, ?array $secrets = null, ?int $version = null): self
    {
        return new self($this->id, $this->campaign, $this->kind, $name ?? $this->name, $secrets ?? $this->secrets, $version ?? $this->version);
    }
}
