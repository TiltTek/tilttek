<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\GameCatalog\Exception\InvalidCollectionFile;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Exception\ShelfException;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;
use Tilttek\GameShelfBundle\Infrastructure\Form\Checks;
use Twig\Environment;

/**
 * What the screens share: the member who looks, asked of `ShelfAccess` before anything is read, the CSRF token of the
 * forms of one button, the refusals in the viewer's language, and the rendering inside the layout of the application.
 * Every answer is private and never kept in a cache, that of a public shelf too: its member may close it at any time.
 */
final readonly class Screens
{
    /** The token of every form made of one button. */
    public const string TOKEN = 'tilttek_game_shelf';

    /** The reasons a button gives to the next page; the others are said on a form. */
    private const array REASONS = ['stale', 'refused', 'invalid'];

    /**
     * @param bool $imports whether a collection file can be imported
     */
    public function __construct(
        private ShelfAccess $access,
        private Environment $twig,
        private CsrfTokenManagerInterface $tokens,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
        private string $layout,
        private bool $imports,
    ) {
    }

    /**
     * The member who looks; a visitor is sent to the login of the firewall.
     */
    public function member(): string
    {
        return $this->access->member() ?? throw new AccessDeniedException('The game shelves are for the members.');
    }

    /**
     * What a page reads. A shelf that keeps changing under its reading asks the browser to come back in a second.
     *
     * @template T
     *
     * @param callable(): T $read
     *
     * @return T
     */
    public function read(callable $read): mixed
    {
        try {
            return $read();
        } catch (ShelfConflict $shelfConflict) {
            throw new ServiceUnavailableHttpException(1, 'The shelf keeps changing.', $shelfConflict);
        }
    }

    /**
     * What a form of one button does, once its token is checked, then the page it goes back to, which says whether it was
     * done or why it was refused. The change is made again when the shelf changed meanwhile.
     *
     * @param callable(): mixed $change
     * @param string            $route  that of the page that follows
     */
    public function act(Request $request, callable $change, string $route): RedirectResponse
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }

        $page = $this->page($request->request->getString('page'));
        $parameters = $page > 1 ? ['page' => $page] : [];

        try {
            Attempts::run($change);
        } catch (ShelfException $shelfException) {
            return $this->redirect($route, [...$parameters, 'refused' => $this->reason($shelfException)]);
        }

        return $this->redirect($route, [...$parameters, 'saved' => 1]);
    }

    /**
     * What a valid form does; false, with the reason on the form, when it is refused. The change makes its own attempts.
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
            $change();
        } catch (EntryNotFound|InvalidCollectionFile|ShelfException $refusal) {
            $form->addError(new FormError($this->translator->trans('refusals.'.$this->reason($refusal), [], Checks::DOMAIN)));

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

        return self::private(new Response($this->twig->render('@TilttekGameShelf/'.$template, [
            ...$context,
            'form' => $form?->createView(),
            'layout' => $this->layout,
            // The page of the list to come back to, once a removal is confirmed or given up.
            'list_page' => $this->page($request->query->getString('page')),
            'signed_in' => null !== $this->access->member(),
            'imports' => $this->imports,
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
     * The page of a list that an address or a button names, or the first.
     */
    private function page(string $asked): int
    {
        return 1 === preg_match('/^[1-9]\d{0,5}$/D', $asked) ? (int) $asked : 1;
    }

    private function reason(EntryNotFound|InvalidCollectionFile|ShelfException $refusal): string
    {
        return match (true) {
            $refusal instanceof EntryNotFound => 'game',
            $refusal instanceof InvalidCollectionFile => 'file',
            $refusal instanceof ShelfConflict => 'stale',
            $refusal instanceof InvalidShelf => 'invalid',
            default => 'refused',
        };
    }
}
