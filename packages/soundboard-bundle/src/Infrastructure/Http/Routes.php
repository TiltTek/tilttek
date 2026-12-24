<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Http;

use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;

/**
 * The names of the bundle's routes, and the table and the seat each one reads from its path.
 */
final class Routes
{
    public const string PLAYER = 'tilttek_soundboard_player';

    public const string SUBSCRIPTION = 'tilttek_soundboard_subscription';

    public const string REMOTE = 'tilttek_soundboard_remote';

    public const string PRESS = 'tilttek_soundboard_press';

    /** A table's reference in the path: a kind, a colon and an identifier without a slash. */
    public const string TABLE = '[a-z][a-z0-9_.-]{0,63}:[^/]{1,255}';

    private function __construct()
    {
    }

    /**
     * @throws NotFoundHttpException when the path does not hold a table's reference
     */
    public static function table(string $table): ResourceReference
    {
        try {
            return ResourceReference::fromString($table);
        } catch (InvalidResource $invalidResource) {
            throw new NotFoundHttpException('No such table.', $invalidResource);
        }
    }

    /**
     * The current viewer at the table of the path.
     *
     * @throws NotFoundHttpException     when the path does not hold a table's reference, or the table has no soundboard
     * @throws AccessDeniedHttpException when the viewer may not listen to the table
     */
    public static function seat(SoundboardRemote $remote, string $table): Seat
    {
        try {
            return $remote->requireSeat(self::table($table));
        } catch (RemoteRefused $remoteRefused) {
            throw new AccessDeniedHttpException('This table is not yours to listen to.', $remoteRefused);
        } catch (UnknownSound $unknownSound) {
            throw new NotFoundHttpException('This table has no soundboard.', $unknownSound);
        }
    }
}
