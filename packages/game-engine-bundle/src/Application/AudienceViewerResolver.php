<?php

declare(strict_types=1);

namespace Tilttek\GameEngineBundle\Application;

use Override;
use Tilttek\GameEngineBundle\Application\Contract\ViewerResolver;

/**
 * The viewer when the application names none: the audience of every table when `view.audience` is on, no one
 * otherwise; that audience reads the whole log of a finished table only when `view.audience_log` is on too. A seat's
 * view needs the application's own resolver, which knows who holds the seat.
 */
final readonly class AudienceViewerResolver implements ViewerResolver
{
    public function __construct(
        private bool $audience = false,
        private bool $log = false,
    ) {
    }

    #[Override]
    public function resolve(string $gameId): Viewer
    {
        return $this->audience ? Viewer::audience(log: $this->log) : Viewer::denied();
    }
}
