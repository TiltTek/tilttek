<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\HomebrewHub\Licence;

#[CoversClass(Licence::class)]
final class LicenceTest extends TestCase
{
    /**
     * @return iterable<string, array{Licence, ?string, bool, bool, bool, bool}>
     */
    public static function licences(): iterable
    {
        yield 'cc0' => [Licence::PublicDomain, 'CC0-1.0', false, true, false, false];
        yield 'cc-by' => [Licence::Attribution, 'CC-BY-4.0', true, true, false, false];
        yield 'cc-by-sa' => [Licence::AttributionShareAlike, 'CC-BY-SA-4.0', true, true, false, true];
        yield 'cc-by-nc' => [Licence::AttributionNonCommercial, 'CC-BY-NC-4.0', true, true, true, false];
        yield 'cc-by-nc-sa' => [Licence::AttributionNonCommercialShareAlike, 'CC-BY-NC-SA-4.0', true, true, true, true];
        yield 'cc-by-nd' => [Licence::AttributionNoDerivatives, 'CC-BY-ND-4.0', true, false, false, false];
        yield 'cc-by-nc-nd' => [Licence::AttributionNonCommercialNoDerivatives, 'CC-BY-NC-ND-4.0', true, false, true, false];
        yield 'all rights reserved' => [Licence::AllRightsReserved, null, false, false, false, false];
    }

    #[DataProvider('licences')]
    public function testEachLicenceSaysWhatItAllows(Licence $licence, ?string $spdx, bool $attribution, bool $remix, bool $nonCommercial, bool $shareAlike): void
    {
        self::assertSame($spdx, $licence->spdx());
        self::assertSame($attribution, $licence->requiresAttribution());
        self::assertSame($remix, $licence->allowsRemix());
        self::assertSame($nonCommercial, $licence->isNonCommercial());
        self::assertSame($shareAlike, $licence->isShareAlike());
    }

    /**
     * The licences a remix by someone else may take, for each licence of the source.
     *
     * @return iterable<string, array{Licence, list<Licence>}>
     */
    public static function remixes(): iterable
    {
        yield 'cc0' => [Licence::PublicDomain, Licence::cases()];
        yield 'cc-by' => [Licence::Attribution, Licence::cases()];
        yield 'cc-by-sa' => [Licence::AttributionShareAlike, [Licence::AttributionShareAlike]];
        yield 'cc-by-nc' => [Licence::AttributionNonCommercial, [Licence::AttributionNonCommercial, Licence::AttributionNonCommercialShareAlike, Licence::AttributionNonCommercialNoDerivatives]];
        yield 'cc-by-nc-sa' => [Licence::AttributionNonCommercialShareAlike, [Licence::AttributionNonCommercialShareAlike]];
        yield 'cc-by-nd' => [Licence::AttributionNoDerivatives, []];
        yield 'cc-by-nc-nd' => [Licence::AttributionNonCommercialNoDerivatives, []];
        yield 'all rights reserved' => [Licence::AllRightsReserved, []];
    }

    /**
     * @param list<Licence> $allowed
     */
    #[DataProvider('remixes')]
    public function testARemixKeepsToTheLicenceOfItsSource(Licence $source, array $allowed): void
    {
        $permitted = array_values(array_filter(Licence::cases(), $source->permitsRemixUnder(...)));

        self::assertSame($allowed, $permitted);
    }
}
