<?php

declare(strict_types=1);

/*
 * The fuzz target of what a member writes that leaves the site, run by `phil-dev fuzz`: the input is split on new
 * lines into a title, an area and an application message. Any input gives an announcement and a message or the
 * library's and phil/listings' own exceptions, never another error. The body always encodes as JSON within Discord's
 * limits, pings no one, and ends with the link, the only one it holds.
 */
use Phil\Listings\Exception\InvalidListing;
use Phil\Listings\Location;
use Phil\Listings\Title;
use Phil\Url\Url;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Discord\ForumAnnouncement;
use Tilttek\LookingForGroup\Discord\ForumTags;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\RpgSystems\Systems;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    [$title, $area, $message] = explode("\n", $input, 3) + ['', '', ''];
    $url = 'https://tables.example/t/1';

    try {
        ApplicationMessage::of($message);
    } catch (InvalidPost) {
    }

    try {
        $announcement = ForumAnnouncement::of(
            Title::of($title),
            new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4)),
            '' === $area ? Location::online() : Location::area($area),
            Url::fromString($url),
            new ForumTags(),
            new Systems(),
        );
    } catch (InvalidListing) {
        return;
    }

    $payload = $announcement->payload();
    json_encode($payload, \JSON_THROW_ON_ERROR);

    if (mb_strlen($payload['thread_name']) > ForumAnnouncement::MAX_THREAD_NAME || mb_strlen($payload['content']) > ForumAnnouncement::MAX_CONTENT || !str_ends_with($payload['content'], $url) || [] !== $payload['allowed_mentions']['parse']) {
        throw new LogicException('A Discord announcement leaves its limits, loses its link or pings someone.');
    }

    if (1 === preg_match('~\](?=\()|://~', substr($payload['content'], 0, -strlen($url)))) {
        throw new LogicException('A Discord announcement holds a link a member wrote.');
    }
});
$config->setMaxLen(400);
