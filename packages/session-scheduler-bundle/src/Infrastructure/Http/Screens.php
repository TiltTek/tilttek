<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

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
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\Exception\ScheduleNotFound;
use Tilttek\SessionScheduler\Exception\SchedulerException;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Checks;
use Twig\Environment;

/**
 * What the screens share: the member who looks, asked of `SessionAccess` before anything is read, the CSRF token of the
 * forms of one button, the refusals in the viewer's language, and the rendering inside the layout of the application.
 * Every answer is private and never kept in a cache.
 */
final readonly class Screens
{
    /** The token of every form made of one button. */
    public const string TOKEN = 'tilttek_session_scheduler';

    private const array REASONS = ['stale', 'refused', 'invalid', 'unconfirmed', 'reply', 'held', 'over'];

    public function __construct(
        private SessionAccess $access,
        private CampaignDirectory $campaigns,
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
        return $this->access->member() ?? throw new AccessDeniedException('The sessions are for the members.');
    }

    /**
     * What the work gives, or a page not found: the same answer for what does not exist and for what the viewer may not
     * know.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function found(callable $work): mixed
    {
        try {
            return $work();
        } catch (ScheduleNotFound $scheduleNotFound) {
            throw new NotFoundHttpException('No such session.', $scheduleNotFound);
        }
    }

    /**
     * Refuses a form whose token is missing or old.
     */
    public function checkToken(Request $request): void
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }
    }

    /**
     * What a form of one button does, once its token is checked, then the page it goes back to, which says whether it was
     * done or why it was refused.
     *
     * @param callable(): mixed         $change
     * @param array<string, string|int> $parameters
     * @param string                    $refused    the reason said when the library refuses the change
     */
    public function act(Request $request, callable $change, string $route, array $parameters, string $refused = 'refused'): RedirectResponse
    {
        $this->checkToken($request);

        try {
            $this->found($change);
        } catch (SchedulerException $schedulerException) {
            return $this->redirect($route, [...$parameters, 'refused' => $this->reason($schedulerException, $refused)]);
        }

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
        } catch (SchedulerException $schedulerException) {
            $form->addError(new FormError($this->translator->trans('refusals.'.$this->reason($schedulerException, 'refused'), [], Checks::DOMAIN)));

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
        $refused = $request->query->getString('refused');
        // A form posts to the address of its page, which may still say what the one before did.
        $answers = true === $form?->isSubmitted();

        return self::private(new Response($this->twig->render('@TilttekSessionScheduler/'.$template, [
            ...$context,
            'form' => $form?->createView(),
            'layout' => $this->layout,
            'plans' => [] !== $this->campaigns->runBy($this->member()),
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

    private function reason(SchedulerException $refusal, string $refused): string
    {
        return match (true) {
            $refusal instanceof ScheduleConflict => 'stale',
            $refusal instanceof InvalidSchedule => 'invalid',
            default => $refused,
        };
    }
}
