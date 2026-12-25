<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\EventListener;

use Phil\Listings\ResponseId;
use Phil\MatchmakingBundle\Domain\Event\IntroductionEnded;
use Phil\MatchmakingBundle\Domain\Event\ResponseDeclined;
use Tilttek\LookingForGroupBundle\Application\PostRecords;

/**
 * Deletes the message of an application once it is over: declined by the author, lapsed at its deadline, or withdrawn
 * after an introduction.
 */
final readonly class EndedApplicationListener
{
    public function __construct(
        private PostRecords $records,
    ) {
    }

    public function onDeclined(ResponseDeclined $event): void
    {
        $this->records->forgetApplication(ResponseId::of($event->response));
    }

    public function onIntroductionEnded(IntroductionEnded $event): void
    {
        $this->records->forgetApplication(ResponseId::of($event->response));
    }
}
