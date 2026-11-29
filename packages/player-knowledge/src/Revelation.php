<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use DateTimeImmutable;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Internal\Identifier;

/**
 * A secret revealed to one knower: when, by whom, how, during which session, and from which character when it was
 * shared. A knower holds at most one revelation of a secret, the first.
 */
final readonly class Revelation
{
    /**
     * @param string      $by      the member who revealed it: the game master, or the player of the character who shared it
     * @param string|null $session the session it was revealed in, if any
     * @param string|null $from    the character who shared it, when the means is Shared, and only then
     *
     * @throws InvalidKnowledge when an identifier is out of its shape, or the character who shared does not go with the means
     */
    public function __construct(
        public string $secret,
        public string $campaign,
        public Knower $knower,
        public DateTimeImmutable $at,
        public string $by,
        public Means $means = Means::Told,
        public ?string $session = null,
        public ?string $from = null,
    ) {
        Identifier::check($secret, 'a secret');
        Identifier::check($campaign, 'a campaign');
        Identifier::check($by, 'the member who revealed a secret');

        if (null !== $session) {
            Identifier::check($session, 'a session');
        }

        if (null !== $from) {
            Identifier::check($from, 'the character who shared a secret');
        }

        if ((Means::Shared === $means) !== (null !== $from)) {
            throw InvalidKnowledge::because('A secret shared names the character who shared it, and only a secret shared does.');
        }
    }
}
