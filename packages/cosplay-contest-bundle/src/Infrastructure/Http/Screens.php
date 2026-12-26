<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Phil\ProposalReview\Exception\ProposalReviewException;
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
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Exception\VoteRefused;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Twig\Environment;

/**
 * What the pages share: the member who looks and what they run, asked of `ContestAccess` before anything is shown, the
 * CSRF token of the forms of one button, the refusals in the viewer's language, and the rendering inside the layout of the
 * application. Every answer is private and never kept in a cache.
 */
final readonly class Screens
{
    public const string DOMAIN = 'tilttek_cosplay_contest';

    /** The token of every form made of one button. */
    public const string TOKEN = 'tilttek_cosplay_contest';

    private const array REASONS = ['refused', 'invalid', 'registration', 'own', 'unconfirmed', 'taken', 'closed', 'changed', 'minor', 'no_order', 'judging', 'judge', 'judged', 'vote_closed', 'badge', 'voted', 'early', 'no_award'];

    public function __construct(
        private ContestAccess $access,
        private ShowStore $shows,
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
        return $this->access->member() ?? throw new AccessDeniedException('This page is for the members.');
    }

    public function organizes(string $contest): bool
    {
        $member = $this->access->member();

        return null !== $member && $this->access->organizes($member, $contest);
    }

    /**
     * A contest the viewer may read: a published one, or one they run.
     */
    public function show(string $contest): Show
    {
        $show = $this->found(fn (): Show => $this->shows->get($contest));

        return $show->published || $this->organizes($contest) ? $show : throw new NotFoundHttpException('No such contest.');
    }

    /**
     * A contest the viewer runs; the same answer for one they do not run and one that does not exist.
     */
    public function run(string $contest): Show
    {
        $this->member();

        return $this->organizes($contest) ? $this->found(fn (): Show => $this->shows->get($contest)) : throw new NotFoundHttpException('No such contest.');
    }

    /**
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
        } catch (ContestNotFound|UnknownEntry $notFound) {
            throw new NotFoundHttpException('No such page.', $notFound);
        }
    }

    /**
     * What a form of one button does, once its token is checked, then the page that says whether it was done or why it was
     * refused.
     *
     * @param callable(): mixed         $change
     * @param array<string, string|int> $parameters
     */
    public function act(Request $request, callable $change, string $route, array $parameters, bool $confirmed = true): RedirectResponse
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }

        $reason = $confirmed ? $this->refusal($change) : 'unconfirmed';

        return $this->redirect($route, [...$parameters, ...null === $reason ? ['saved' => 1] : ['refused' => $reason]]);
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

        $reason = $this->refusal($change);

        if (null !== $reason) {
            $form->addError(new FormError($this->translator->trans('refusals.'.$reason, [], self::DOMAIN)));
        }

        return null === $reason;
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
    public function render(Request $request, string $template, ?Show $show, array $context = [], ?FormInterface $form = null): Response
    {
        $member = $this->access->member();
        $refused = $request->query->getString('refused');
        $answers = true === $form?->isSubmitted();

        return self::private(new Response($this->twig->render('@TilttekCosplayContest/'.$template, [
            'show' => $show,
            'member' => $member,
            'organizes' => $show instanceof Show && $this->organizes($show->contest->id),
            'judges' => null !== $member && array_any($show->judges ?? [], static fn (array $judges): bool => \in_array($member, $judges, true)),
            ...$context,
            'form' => $form?->createView(),
            'layout' => $this->layout,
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
     * Runs the change, and gives the reason of its refusal.
     *
     * @param callable(): mixed $change
     */
    private function refusal(callable $change): ?string
    {
        try {
            $this->found($change);
        } catch (ContestRefused $refused) {
            return $refused->reason;
        } catch (RegistrationRefused) {
            return 'registration';
        } catch (VoteRefused) {
            return 'own';
        } catch (CosplayContestExceptionInterface) {
            return 'invalid';
        } catch (ProposalReviewException) {
            return 'refused';
        }

        return null;
    }
}
