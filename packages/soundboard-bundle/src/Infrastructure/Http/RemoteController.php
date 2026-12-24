<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Http;

use Phil\Ddd\Exception\InvalidValue;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Tilttek\SoundboardBundle\Application\RemoteAction;
use Tilttek\SoundboardBundle\Application\RemoteOrder;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;
use Twig\Environment;

/**
 * The remote control of a table, for its game master and the players its board lets play a sound:
 *
 * - `GET /soundboard/{table}/remote` draws it, a form per button, so that it works without JavaScript;
 * - `POST /soundboard/{table}/remote` presses a button, checked against the CSRF token of the form, then answers the
 *   cue pushed as JSON to a request that accepts it — the Stimulus controller's —, or sends the form back to the
 *   remote control, which says what was sent.
 *
 * Refused presses answer 403, a button of nothing the soundboard holds 404, a form out of its shape 400. No answer is
 * cached.
 */
final readonly class RemoteController
{
    public const string TEMPLATE = '@TilttekSoundboard/remote.html.twig';

    /** Stateless: the bundle adds it to the `stateless_token_ids` of FrameworkBundle. */
    public const string TOKEN = 'tilttek_soundboard_remote';

    public function __construct(
        private SoundboardRemote $remote,
        private Environment $twig,
        private UrlGeneratorInterface $urls,
        private CsrfTokenManagerInterface $csrf,
        private string $layout,
    ) {
    }

    public function show(Request $request, string $table): Response
    {
        $seat = Routes::seat($this->remote, $table);

        if (!$seat->hasRemote()) {
            throw new AccessDeniedHttpException('The board of this table does not let you play a sound.');
        }

        $sent = $request->query->get('sent');
        $response = new Response($this->twig->render(self::TEMPLATE, [
            'layout' => $this->layout,
            'seat' => $seat,
            'sent' => \is_string($sent) ? RemoteAction::tryFrom($sent) : null,
        ]));
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    public function press(Request $request, string $table): Response
    {
        $reference = Routes::table($table);
        $token = $request->request->get('_token');

        if (!$this->csrf->isTokenValid(new CsrfToken(self::TOKEN, \is_string($token) ? $token : ''))) {
            throw new AccessDeniedHttpException('The form of the remote control expired: draw it again.');
        }

        try {
            $cue = $this->remote->press($reference, RemoteOrder::fromForm($request->request->all()));
        } catch (InvalidValue $invalidValue) {
            throw new BadRequestHttpException($invalidValue->getMessage(), $invalidValue);
        } catch (RemoteRefused $remoteRefused) {
            throw new AccessDeniedHttpException($remoteRefused->getMessage(), $remoteRefused);
        } catch (UnknownSound $unknownSound) {
            throw new NotFoundHttpException($unknownSound->getMessage(), $unknownSound);
        }

        $response = 'json' === $request->getPreferredFormat('html')
            ? new JsonResponse(['cue' => $cue->toArray()])
            : new RedirectResponse($this->urls->generate(Routes::REMOTE, ['table' => $reference->toString(), 'sent' => $cue->action->value]), Response::HTTP_SEE_OTHER);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
