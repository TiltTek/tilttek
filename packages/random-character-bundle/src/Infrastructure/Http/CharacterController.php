<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\Http;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Tilttek\RandomCharacter\CharacterRoller;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\Exception\InvalidSeed;
use Tilttek\RandomCharacter\Exception\RollFailed;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\Contract\CharacterTaker;
use Tilttek\RandomCharacterBundle\Application\Exception\TakingRefused;
use Tilttek\RandomCharacterBundle\Infrastructure\View\CharacterPresenter;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Twig\Environment;

/**
 * The pages that roll a character. The button posts, and the answer goes to an address that holds the seed drawn: opened
 * again, or shared, it gives the same character. Nothing is kept, so the roll needs no token; making a sheet does.
 */
final readonly class CharacterController
{
    public const string INDEX = 'tilttek_random_character_index';

    public const string ROLL = 'tilttek_random_character_roll';

    public const string SHOW = 'tilttek_random_character_show';

    public const string TAKE = 'tilttek_random_character_take';

    /** The token of the button that makes a sheet. */
    public const string TOKEN = 'tilttek_random_character';

    /** The identifier of the character's heading, which the address names so that it receives the focus. */
    public const string HEADING = 'tilttek-random-character';

    /**
     * @param CharacterRoller $roller the roller that tells the observers
     * @param CharacterRoller $replay the roller of a seed already drawn, which tells nobody
     */
    public function __construct(
        private bool $enabled,
        private RulesCatalogue $catalogue,
        private CharacterRoller $roller,
        private CharacterRoller $replay,
        private CharacterPresenter $presenter,
        private Environment $twig,
        private UrlGeneratorInterface $urls,
        private string $layout,
        private ?RateLimiterFactoryInterface $limiter = null,
        private ?CharacterTaker $taker = null,
        private ?CsrfTokenManagerInterface $tokens = null,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * The choice of the rules, and the button.
     */
    public function index(): Response
    {
        $this->open();

        return $this->page();
    }

    /**
     * Rolls a character with a seed of its own, then goes to its address.
     */
    public function roll(Request $request): Response
    {
        $this->open();
        $rules = $this->rules($request->request->getString('rules'));
        $this->limit($request);

        try {
            $character = $this->roller->roll($rules);
        } catch (InvalidRules|RollFailed $failure) {
            return $this->failed($rules, $failure);
        }

        return $this->answer(new RedirectResponse(
            $this->urls->generate(self::SHOW, ['rules' => $rules->key, 'seed' => $character->seed, '_fragment' => self::HEADING]),
            Response::HTTP_SEE_OTHER,
        ));
    }

    /**
     * The character of a seed, or the button of these rules when the address has none.
     */
    public function show(Request $request, string $rules): Response
    {
        $this->open();
        $creation = $this->rules($rules);

        return $request->query->has('seed') ? $this->character($request, $creation, $request->query->getString('seed')) : $this->page($creation);
    }

    /**
     * Makes a sheet of the character in the application, then goes to it.
     */
    public function take(Request $request, string $rules): Response
    {
        $this->open();
        $creation = $this->rules($rules);

        if (!$this->taker instanceof CharacterTaker) {
            throw new NotFoundHttpException('No such page.');
        }

        if (true !== $this->tokens?->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; reload the page.');
        }

        return $this->character($request, $creation, $request->request->getString('seed'), $this->taker);
    }

    /**
     * The page of a character, or its sheet when somebody takes it.
     */
    private function character(Request $request, CreationRules $rules, string $seed, ?CharacterTaker $taker = null): Response
    {
        $this->limit($request);

        try {
            $character = $this->replay->roll($rules, $seed);
            $view = $this->presenter->present($character, $rules);
        } catch (InvalidSeed) {
            return $this->page($rules, ['error' => 'errors.seed'], Response::HTTP_BAD_REQUEST);
        } catch (InvalidRules|RollFailed $failure) {
            return $this->failed($rules, $failure);
        }

        $mayTake = true === $this->taker?->mayTake($character);

        if (!$taker instanceof CharacterTaker) {
            return $this->page($rules, ['character' => $view, 'may_take' => $mayTake]);
        }

        if (!$mayTake) {
            throw new AccessDeniedException('This person makes no sheet of this character.');
        }

        try {
            return $this->answer(new RedirectResponse($taker->take($character), Response::HTTP_SEE_OTHER));
        } catch (TakingRefused $takingRefused) {
            return $this->page($rules, ['character' => $view, 'may_take' => true, 'refused' => $takingRefused->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    private function open(): void
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException('No such page.');
        }
    }

    private function rules(string $key): CreationRules
    {
        return $this->catalogue->has($key) ? $this->catalogue->get($key) : throw new NotFoundHttpException('No such creation rules.');
    }

    /**
     * Every address that rolls counts, the shared ones too: each costs a draw.
     */
    private function limit(Request $request): void
    {
        $limit = $this->limiter?->create($request->getClientIp() ?? 'unknown')->consume();

        if ($limit instanceof RateLimit && !$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(gmdate('D, d M Y H:i:s \G\M\T', $limit->getRetryAfter()->getTimestamp()), 'Too many characters rolled; wait a little.');
        }
    }

    private function failed(CreationRules $rules, InvalidRules|RollFailed $failure): Response
    {
        $this->logger?->error('The creation rules {rules} gave no character.', ['rules' => $rules->key, 'exception' => $failure]);

        return $this->page($rules, ['error' => 'errors.roll'], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function page(?CreationRules $rules = null, array $context = [], int $status = Response::HTTP_OK): Response
    {
        return $this->answer(new Response($this->twig->render('@TilttekRandomCharacter/index.html.twig', $context + [
            'layout' => $this->layout,
            'rules' => $rules?->key,
            'character' => null,
            'may_take' => false,
            'error' => null,
            'refused' => null,
            'domain' => Labels::DOMAIN,
            'token' => self::TOKEN,
            'heading' => self::HEADING,
        ]), $status));
    }

    /**
     * Out of the search engines, and out of the caches: a page may hold a button for one person only.
     *
     * @template T of Response
     *
     * @param T $response
     *
     * @return T
     */
    private function answer(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
