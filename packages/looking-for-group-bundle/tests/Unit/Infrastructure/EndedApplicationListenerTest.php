<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use Phil\Listings\ListingId;
use Phil\MatchmakingBundle\Domain\DeclineReason;
use Phil\MatchmakingBundle\Domain\Event\IntroductionEnded;
use Phil\MatchmakingBundle\Domain\Event\ResponseDeclined;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroupBundle\Infrastructure\EventListener\EndedApplicationListener;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;

#[CoversClass(EndedApplicationListener::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class EndedApplicationListenerTest extends TestCase
{
    public function testAnApplicationThatIsOverLosesItsMessageAndTheOthersKeepTheirs(): void
    {
        foreach ([Site::inMemory(), Site::onDoctrine()] as $site) {
            $listener = new EndedApplicationListener($site->records);
            $site->members->listener = static function (object $event) use ($listener): void {
                match (true) {
                    $event instanceof ResponseDeclined => $listener->onDeclined($event),
                    $event instanceof IntroductionEnded => $listener->onIntroductionEnded($event),
                    default => null,
                };
            };
            $site->campaign('C-1');
            $site->oneShot('T-1');
            $declined = $site->apply('C-1', 'R-1', 'one');
            $site->apply('C-1', 'R-2', 'two');
            $ended = $site->apply('T-1', 'R-3', 'three');
            $site->apply('T-1', 'R-4', 'four');

            $site->matchmaking->decline(ListingId::of('C-1'), $declined, DeclineReason::cases()[0]);
            // Called on the bundle itself, as an application may.
            $site->matchmaking->withdraw($ended);

            self::assertSame([null, 'I played twice.', null, 'I played twice.'], array_map($site->message(...), ['R-1', 'R-2', 'R-3', 'R-4']));

            $site->clock->modify('+8 days');
            $site->matchmaking->sweep();

            self::assertNull($site->message('R-2'), 'An application left without an answer lapses.');
            self::assertSame('I played twice.', $site->message('R-4'));
        }
    }
}
