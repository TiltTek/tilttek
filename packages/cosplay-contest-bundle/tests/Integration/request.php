<?php

declare(strict_types=1);

/*
 * One request of a race, in a process of its own: it waits for the instant given, sends what it is asked to, and prints the
 * answer. Run by ServerTestCase only.
 */

use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Tests\Integration\ServerDatabase;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

foreach ([dirname(__DIR__, 4).'/vendor/autoload.php', dirname(__DIR__, 2).'/vendor/autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;

        break;
    }
}

$arguments = array_filter((array) ($_SERVER['argv'] ?? []), is_string(...));
$what = $arguments[1] ?? '';
[$entry, $who] = explode(' ', $arguments[2] ?? '') + ['', ''];
$start = (float) ($arguments[3] ?? '0');
$site = new Site(ServerDatabase::open((string) getenv('REQUEST_DATABASE_URL')));
$show = $site->show();

if ('vote' === $what) {
    $site->judging();
}

usleep(max(0, (int) (($start - microtime(true)) * 1_000_000)));

try {
    if ('vote' === $what) {
        $site->poll->cast($show, $who, $entry);
        echo 'kept';
    } else {
        echo $site->enter($entry, $who, 'solo')->value;
    }
} catch (ContestRefused $refused) {
    echo $refused->reason;
} catch (Throwable $failure) {
    echo $failure::class;
}
