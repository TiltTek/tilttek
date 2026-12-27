<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Exception\PlayLogException;
use Tilttek\PlayLog\Exception\PlayNotFound;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\Form\Checks;
use Twig\Environment;

/**
 * What the screens share: the member who looks, asked of `PlayerAccess` before anything is read, the CSRF token of the
 * forms of one button, the refusals in the viewer's language, and the rendering inside the layout of the application.
 * Every answer is private and never kept in a cache.
 */
final readonly class Screens
{
    /** The token of every form made of one button. */
    public const string TOKEN = 'tilttek_play_log';

    private const array REASONS = ['stale', 'refused', 'invalid', 'game', 'unconfirmed'];

    public function __construct(
        private PlayerAccess $access,
        private PlayReader $reader,
        private Environment $twig,
        private CsrfTokenManagerInterface $tokens,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
        private string $layout,
    ) {
    }

    /**
     * The member who looks; a visitor is sent to the login of the firewall.
     */
    public function member(): string
    {
        return $this->access->member() ?? throw new AccessDeniedException('The play log is for the members.');
    }

    /**
     * What the work reads, or a page not found: the same answer for what does not exist and for what the viewer may not
     * know.
     *
     * @template T
     *
     * @param callable(): T $read
     *
     * @return T
     */
    public function found(callable $read): mixed
    {
        try {
            return $read();
        } catch (PlayNotFound $playNotFound) {
            throw new NotFoundHttpException('No such play.', $playNotFound);
        }
    }

    /**
     * What a form of one button does, once its token is checked, then the page it goes back to, which says whether it was
     * done or why it was refused.
     *
     * @param callable(): mixed                             $change
     * @param array{string, array<string, string|int>}      $next   the route and the parameters of the page that follows
     * @param array{string, array<string, string|int>}|null $back   those of the page that says why it was refused; the same when null
     */
    public function act(Request $request, callable $change, array $next, ?array $back = null): RedirectResponse
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }

        try {
            $this->found($change);
        } catch (EntryNotFound|PlayLogException $refusal) {
            [$route, $parameters] = $back ?? $next;

            return $this->redirect($route, [...$parameters, 'refused' => $this->reason($refusal)]);
        }

        [$route, $parameters] = $next;

        return $this->redirect($route, [...$parameters, 'saved' => 1]);
    }

    /**
     * What a valid form does; false, with the reason on the form, when it is refused.
     *
     * @template T
     *
     * @param FormInterface<T>  $form
     * @param callable(): mixed $change
     */
    public function submit(FormInterface $form, callable $change): bool
    {
        if (!$form->isSubmitted() || !$form->isValid()) {
            return false;
        }

        try {
            $this->found($change);
        } catch (EntryNotFound|PlayLogException $refusal) {
            $form->addError(new FormError($this->translator->trans('refusals.'.$this->reason($refusal), [], Checks::DOMAIN)));

            return false;
        }

        return true;
    }

    /**
     * A version as a form gives it back; 0, which no play kept has, when it is not one.
     */
    public static function version(?string $version): int
    {
        return 1 === preg_match('/^\d{1,9}$/D', $version ?? '') ? (int) $version : 0;
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public function redirect(string $route, array $parameters = []): RedirectResponse
    {
        return self::private(new RedirectResponse($this->urls->generate($route, $parameters), Response::HTTP_SEE_OTHER));
    }

    /**
     * @template T
     *
     * @param array<string, mixed>  $context
     * @param FormInterface<T>|null $form    the form of the page; shown again after it was sent, it answers 422
     */
    public function render(Request $request, string $template, array $context = [], ?FormInterface $form = null, ?bool $answers = null): Response
    {
        $member = $this->member();
        $refused = $request->query->getString('refused');
        // A form posts to the address of its page, which may still say what the one before did.
        $answers ??= true === $form?->isSubmitted();

        return self::private(new Response($this->twig->render('@TilttekPlayLog/'.$template, [
            ...$context,
            'form' => $form?->createView(),
            'layout' => $this->layout,
            'groups' => $this->access->groups($member),
            'waiting' => $this->reader->count(PlayQuery::pendingFor($member)),
            'saved' => !$answers && $request->query->has('saved'),
            'refused' => !$answers && \in_array($refused, self::REASONS, true) ? $refused : null,
        ]), $answers ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /**
     * @template T of Response
     *
     * @param T $response
     *
     * @return T
     */
    public static function private(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    private function reason(EntryNotFound|PlayLogException $refusal): string
    {
        return match (true) {
            $refusal instanceof EntryNotFound => 'game',
            $refusal instanceof PlayConflict => 'stale',
            $refusal instanceof InvalidPlay => 'invalid',
            default => 'refused',
        };
    }
}
