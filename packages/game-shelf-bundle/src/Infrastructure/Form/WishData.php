<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;

/**
 * A wish as the form gives it, without its game, which the address of the page names.
 *
 * @internal
 */
final class WishData
{
    /** @var list<WishKind> */
    public array $kinds = [WishKind::Wishlist];

    public ?WishLevel $level = null;

    public static function of(Wish $wish): self
    {
        $data = new self();
        $data->kinds = $wish->kinds;
        $data->level = $wish->level;

        return $data;
    }

    /**
     * @throws InvalidShelf when no kind is chosen
     */
    public function wish(string $game): Wish
    {
        return new Wish($game, $this->kinds, $this->level);
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ([] === $this->kinds) {
            Checks::refuse($context, 'kinds', 'wish.no_kind');
        }
    }
}
