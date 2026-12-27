<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\GameNight\Exception\GameNightException;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNightBundle\Application\Attempts;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Infrastructure\Form\Checks;
use Twig\Environment;

/**
 * What the screens share: the member who looks, asked of `NightAccess` before anything is read, the CSRF token of the
 * forms of one button, the refusals in the viewer's language, and the rendering inside the layout of the application.
 * Every answer is private and never kept in a cache.
 */
final readonly class Screens
{
    /** The token of every form made of one button. */
    public const string TOKEN = 'tilttek_game_night';

    private const array REASONS = ['stale', 'refused', 'invalid', 'game', 'unconfirmed', 'signup', 'table', 'seat', 'publish', 'played'];

    public function __construct(
        private NightAccess $access,
        private NightReader $reader,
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
        return $this->access->member() ?? throw new AccessDeniedException('The game nights are for the members.');
    }

    /**
     * What a page reads, or a page not found: the same answer for what does not exist and for what the viewer may not
     * know. A night that keeps changing under its reading asks the browser to come back in a second.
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
            return $this->known($read);
        } catch (NightConflict $nightConflict) {
            throw new ServiceUnavailableHttpException(1, 'The night keeps changing.', $nightConflict);
        }
    }

    /**
     * What a form of one button does, once its token is checked, then the page it goes back to, which says whether it was
     * done or why it was refused. The change is made again when the night changed meanwhile.
     *
     * @param callable(): mixed                             $change
     * @param array{string, array<string, string|int>}      $next    the route and the parameters of the page that follows
     * @param array{string, array<string, string|int>}|null $back    those of the page that says why it was refused; the same when null
     * @param string                                        $refused the reason said when the library refuses the change
     */
    public function act(Request $request, callable $change, array $next, ?array $back = null, string $refused = 'refused'): RedirectResponse
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }

        try {
            $this->known(static fn (): mixed => Attempts::run($change));
        } catch (EntryNotFound|GameNightException $refusal) {
            [$route, $parameters] = $back ?? $next;

            return $this->redirect($route, [...$parameters, 'refused' => $this->reason($refusal, $refused)]);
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
     * @param string            $refused the reason said when the library refuses the change
     */
    public function submit(FormInterface $form, callable $change, string $refused = 'refused'): bool
    {
        if (!$form->isSubmitted() || !$form->isValid()) {
            return false;
        }

        try {
            $this->known($change);
        } catch (EntryNotFound|GameNightException $refusal) {
            $form->addError(new FormError($this->translator->trans('refusals.'.$this->reason($refusal, $refused), [], Checks::DOMAIN)));

            return false;
        }

        return true;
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
    public function render(Request $request, string $template, array $context = [], ?FormInterface $form = null): Response
    {
        $member = $this->member();
        $refused = $request->query->getString('refused');
        // A form posts to the address of its page, which may still say what the one before did.
        $answers = true === $form?->isSubmitted();
        $plans = $this->access->plans($member) || $this->access->manages($member);

        return self::private(new Response($this->twig->render('@TilttekGameNight/'.$template, [
            ...$context,
            'form' => $form?->createView(),
            'layout' => $this->layout,
            'plans' => $plans,
            // A manager may give a night to a member who plans none.
            'hosts' => $plans || $this->reader->hosts($member),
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

    /**
     * What the work gives, or a page not found when there is no such night.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function known(callable $work): mixed
    {
        try {
            return $work();
        } catch (NightNotFound $nightNotFound) {
            throw new NotFoundHttpException('No such night.', $nightNotFound);
        }
    }

    private function reason(EntryNotFound|GameNightException $refusal, string $refused): string
    {
        return match (true) {
            $refusal instanceof EntryNotFound => 'game',
            $refusal instanceof NightConflict => 'stale',
            $refusal instanceof InvalidNight => 'invalid',
            default => $refused,
        };
    }
}
