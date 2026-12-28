<?php

declare(strict_types=1);

namespace Tilttek\Stickers\Contract;

use Tilttek\Stickers\Sticker;

/**
 * The stickers of the site, from its configuration or its database. A code names one sticker for good: placements and
 * holders keep the code alone, so that a code given to another sticker would change what is placed and owned.
 */
interface StickerCatalog
{
    public function get(string $code): ?Sticker;

    /**
     * Every sticker of the catalogue, retired ones included, in the catalogue's order.
     *
     * @return list<Sticker>
     */
    public function all(): array;
}
