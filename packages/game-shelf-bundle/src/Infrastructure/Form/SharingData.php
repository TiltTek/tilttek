<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Tilttek\GameShelf\Visibility;

/**
 * Who sees the shelf, as the form gives it.
 *
 * @internal
 */
final class SharingData
{
    public ?Visibility $shelf = Visibility::Private;

    public ?Visibility $wishlist = Visibility::Private;

    public bool $nights = false;
}
