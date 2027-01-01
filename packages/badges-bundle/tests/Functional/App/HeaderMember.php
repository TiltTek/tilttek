<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Functional\App;

use Override;
use Phil\Resource\ResourceReference;
use Symfony\Component\HttpFoundation\RequestStack;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;

/**
 * The member named by the header `X-Member`; a visitor without it.
 */
final readonly class HeaderMember implements MemberResolver
{
    public function __construct(
        private RequestStack $requests,
    ) {
    }

    #[Override]
    public function current(): ?ResourceReference
    {
        $member = $this->requests->getCurrentRequest()?->headers->get('X-Member');

        return null === $member ? null : ResourceReference::of('member', $member);
    }
}
