<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional\App;

use Override;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacterBundle\Application\Contract\CharacterTaker;
use Tilttek\RandomCharacterBundle\Application\Exception\TakingRefused;

final class Taker implements CharacterTaker
{
    public bool $may = true;

    public ?string $refusal = null;

    /** @var list<RandomCharacter> */
    public array $taken = [];

    #[Override]
    public function mayTake(RandomCharacter $character): bool
    {
        return $this->may;
    }

    #[Override]
    public function take(RandomCharacter $character): string
    {
        if (null !== $this->refusal) {
            throw TakingRefused::because($this->refusal);
        }

        $this->taken[] = $character;

        return '/sheets/1';
    }
}
