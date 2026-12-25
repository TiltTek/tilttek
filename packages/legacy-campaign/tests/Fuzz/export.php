<?php

declare(strict_types=1);

/*
 * The fuzz target of an export read back, run by `phil-dev fuzz`: the input is the JSON of the file. Any JSON gives a
 * campaign or the library's own exception, never another error; and a campaign read is restored, then exported into a
 * file that is read again as the same campaign.
 */
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Exception\LegacyCampaignExceptionInterface;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $export = CampaignExport::read(json_decode($input, true));
    } catch (LegacyCampaignExceptionInterface) {
        return;
    }

    $campaign = new LegacyCampaign(new InMemoryLegacyCampaignStore());
    $campaign->restore($export);

    $json = json_encode($campaign->export($export->campaign, Perspective::GameMaster), \JSON_THROW_ON_ERROR);

    if (CampaignExport::read(json_decode($json, true, 512, \JSON_THROW_ON_ERROR)) !== $export) {
        throw new LogicException('A campaign exported again is another one.');
    }
});
$config->setMaxLen(6_000);
