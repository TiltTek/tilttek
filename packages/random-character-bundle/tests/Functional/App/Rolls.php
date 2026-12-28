<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional\App;

use Tilttek\RandomCharacter\Event\CharacterRolled;

/**
 * A listener of the application that keeps the rolls it hears of.
 */
final class Rolls
{
    /** @var list<CharacterRolled> */
    public array $heard = [];

    public function __invoke(CharacterRolled $event): void
    {
        $this->heard[] = $event;
    }
}
