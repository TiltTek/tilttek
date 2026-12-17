<?php

declare(strict_types=1);

namespace Tilttek\LootTables;

use Tilttek\LootTables\Exception\InvalidLoot;

/**
 * Where a table comes from and under which licence it may be used: what an export, a box sheet or a product page
 * names beside the table, so that tables of different licences are never passed off as one.
 *
 * It describes the table, not what it gives: it is not part of the fingerprint of a box, and a licence corrected after
 * a draw was committed does not change the draw.
 */
final readonly class Provenance
{
    public const int MAX_LICENCE = 100;

    public const int MAX_SOURCE = 200;

    public const int MAX_VERSION = 64;

    /**
     * @param string      $licence an SPDX identifier such as `CC-BY-4.0`, or the licence in words: 1 to 100 characters
     * @param string      $source  the work and its authors the table comes from: 1 to 200 characters
     * @param string|null $url     where the source is published: an `http` or `https` URL of 1 to 2048 visible ASCII characters
     * @param string|null $version the edition or version of the source: 1 to 64 characters
     *
     * @throws InvalidLoot
     */
    public function __construct(
        public string $licence,
        public string $source,
        public ?string $url = null,
        public ?string $version = null,
    ) {
        LootEntry::checkName($licence, 'The licence of a table', self::MAX_LICENCE);
        LootEntry::checkName($source, 'The source of a table', self::MAX_SOURCE);

        // Only a web address: a page links to it, and a `javascript:` or `data:` URL must never reach an href.
        if (null !== $url && 1 !== preg_match('~^https?://[\x21-\x7E]{1,2040}$~iD', $url)) {
            throw InvalidLoot::because('The URL of the source of a table is an http or https URL of 1 to 2048 visible ASCII characters.');
        }

        if (null !== $version) {
            LootEntry::checkName($version, 'The version of the source of a table', self::MAX_VERSION);
        }
    }
}
