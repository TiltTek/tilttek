<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

/**
 * The licence an author chooses for a release: one of the Creative Commons 4.0 licences, the public domain dedication,
 * or all rights reserved. It says whether others may remix the release, and under which licence.
 */
enum Licence: string
{
    case PublicDomain = 'cc0';
    case Attribution = 'cc-by';
    case AttributionShareAlike = 'cc-by-sa';
    case AttributionNonCommercial = 'cc-by-nc';
    case AttributionNonCommercialShareAlike = 'cc-by-nc-sa';
    case AttributionNoDerivatives = 'cc-by-nd';
    case AttributionNonCommercialNoDerivatives = 'cc-by-nc-nd';
    case AllRightsReserved = 'all-rights-reserved';

    /**
     * The SPDX identifier of the licence, or null for all rights reserved.
     */
    public function spdx(): ?string
    {
        return match ($this) {
            self::PublicDomain => 'CC0-1.0',
            self::Attribution => 'CC-BY-4.0',
            self::AttributionShareAlike => 'CC-BY-SA-4.0',
            self::AttributionNonCommercial => 'CC-BY-NC-4.0',
            self::AttributionNonCommercialShareAlike => 'CC-BY-NC-SA-4.0',
            self::AttributionNoDerivatives => 'CC-BY-ND-4.0',
            self::AttributionNonCommercialNoDerivatives => 'CC-BY-NC-ND-4.0',
            self::AllRightsReserved => null,
        };
    }

    /**
     * Whether the licence asks that the author be credited.
     */
    public function requiresAttribution(): bool
    {
        return self::PublicDomain !== $this && self::AllRightsReserved !== $this;
    }

    /**
     * Whether others may remix a release under this licence.
     */
    public function allowsRemix(): bool
    {
        return match ($this) {
            self::AttributionNoDerivatives, self::AttributionNonCommercialNoDerivatives, self::AllRightsReserved => false,
            default => true,
        };
    }

    /**
     * Whether the licence keeps others from commercial use.
     */
    public function isNonCommercial(): bool
    {
        return match ($this) {
            self::AttributionNonCommercial, self::AttributionNonCommercialShareAlike, self::AttributionNonCommercialNoDerivatives => true,
            default => false,
        };
    }

    /**
     * Whether a remix of a release under this licence keeps the same licence.
     */
    public function isShareAlike(): bool
    {
        return self::AttributionShareAlike === $this || self::AttributionNonCommercialShareAlike === $this;
    }

    /**
     * Whether someone other than the author may remix a release under this licence and publish the remix under the
     * other one: never when the licence forbids derivatives; under the same licence alone when it shares alike; under a
     * non-commercial licence alone when it is non-commercial.
     */
    public function permitsRemixUnder(self $remix): bool
    {
        if (!$this->allowsRemix()) {
            return false;
        }

        if ($this->isShareAlike()) {
            return $remix === $this;
        }

        return !$this->isNonCommercial() || $remix->isNonCommercial();
    }
}
