<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Scan;

use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Throwable;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;

/**
 * Gives the badge a visitor scanned to the account they sign in to, a new one included. A failure is logged and never
 * stops the sign-in: the session keeps the code for the next one.
 */
final readonly class ClaimOnSignIn
{
    public function __construct(
        private ScanDesk $desk,
        private MemberResolver $members,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();

        // An API client signs in at each request without a session: none is started for it.
        if (!$request->hasPreviousSession()) {
            return;
        }

        try {
            $member = $this->members->current();

            if ($member instanceof ResourceReference) {
                $this->desk->claim($request->getSession(), $member);
            }
        } catch (Throwable $throwable) {
            $this->logger?->error('The badge scanned before signing in was not given.', ['exception' => $throwable]);
        }
    }
}
