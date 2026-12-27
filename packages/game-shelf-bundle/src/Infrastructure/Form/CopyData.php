<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\InvalidShelf;

/**
 * A copy as the form gives it, without its game, which the address of the page names.
 *
 * @internal
 */
final class CopyData
{
    /** @var list<CopyStatus> */
    public array $statuses = [CopyStatus::Owned];

    public ?string $edition = null;

    public ?string $location = null;

    public bool $bringable = true;

    /** Drawn with the page of a new copy, so that the same form sent twice adds it once. */
    public ?string $key = null;

    public static function of(Copy $copy): self
    {
        $data = new self();
        $data->statuses = $copy->statuses;
        $data->edition = $copy->edition;
        $data->location = $copy->location;
        $data->bringable = $copy->bringable;

        return $data;
    }

    /**
     * @throws InvalidShelf when a value is out of its bounds
     */
    public function copy(string $id, string $game): Copy
    {
        return new Copy($id, $game, $this->statuses, $this->edition, $this->location, $this->bringable);
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $owned = \in_array(CopyStatus::Owned, $this->statuses, true);

        if ([] === $this->statuses) {
            Checks::refuse($context, 'statuses', 'copy.no_status');
        } elseif ($owned && \in_array(CopyStatus::PreviouslyOwned, $this->statuses, true)) {
            Checks::refuse($context, 'statuses', 'copy.owned_twice');
        } elseif (!$owned && \in_array(CopyStatus::ForTrade, $this->statuses, true)) {
            Checks::refuse($context, 'statuses', 'copy.trade_not_owned');
        }
    }
}
