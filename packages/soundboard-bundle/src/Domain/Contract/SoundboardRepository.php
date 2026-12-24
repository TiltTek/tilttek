<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Domain\Contract;

use Tilttek\SoundboardBundle\Domain\Soundboard;

/**
 * Where the soundboard of each table is read from: the bundle's configuration by default, or the application's own
 * store.
 */
interface SoundboardRepository
{
    /**
     * @param string $table the table's reference, as `ResourceReference::toString()` writes it
     */
    public function forTable(string $table): ?Soundboard;
}
