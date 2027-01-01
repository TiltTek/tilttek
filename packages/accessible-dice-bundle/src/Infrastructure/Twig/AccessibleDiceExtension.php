<?php

declare(strict_types=1);

namespace Tilttek\AccessibleDiceBundle\Infrastructure\Twig;

use Tilttek\AccessibleDiceBundle\Application\AccessibleDice;
use Tilttek\AccessibleDiceBundle\Application\DieChoice;
use Tilttek\AccessibleDiceBundle\Application\Exception\InvalidChoice;
use Tilttek\AccessibleDiceBundle\Application\FaceDescriber;
use Tilttek\AccessibleDiceBundle\Application\FaceDescription;
use Tilttek\AccessibleDiceBundle\Application\Politeness;
use Tilttek\AccessibleDiceBundle\Application\RollAnnouncer;
use Tilttek\AccessibleDiceBundle\Application\Words;
use Tilttek\Dice\Result\PoolResult;
use Twig\Attribute\AsTwigFunction;
use Twig\Environment;

/**
 * The accessible dice in templates:
 *
 * - `accessible_dice(action, ...)` draws the form: the dice offered as large choices, each face of a custom die
 *   described, how many and a modifier, the expression they make, an opt-in to hear the results read aloud, and the
 *   region where a result is announced — the one the form was answered with, then each roll of a dice tower on the
 *   same page;
 * - `accessible_dice_announcement(result, name)` gives the sentence a roll is announced with;
 * - `accessible_dice_line(result)` writes a roll on one line: the dice, the modifier and the signed total;
 * - `accessible_dice_faces(die)` describes the faces of a custom die.
 */
final readonly class AccessibleDiceExtension
{
    public const string TEMPLATE = '@TilttekAccessibleDice/dice.html.twig';

    /** What the identifiers of a form start with when the template does not say: a letter, then letters, digits, "_" or "-". */
    public const string ID_PATTERN = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/D';

    /** What the identifiers of a form start with by default, followed by a random suffix for each form drawn. */
    public const string ID_PREFIX = 'tilttek-accessible-dice-';

    /** The sentences the Stimulus controller announces a roll of a dice tower with, their placeholders kept. */
    public const array SENTENCES = ['with_dice' => 'roll.with_dice', 'without_dice' => 'roll.without_dice', 'many' => 'roll.many', 'partial' => 'roll.partial', 'total' => 'roll.total', 'gave' => 'roll.gave', 'nothing' => 'roll.nothing', 'dropped' => 'roll.dropped', 'by' => 'roll.by'];

    public function __construct(
        private AccessibleDice $dice,
        private FaceDescriber $describer,
        private RollAnnouncer $announcer,
        private Words $words = new Words(),
        private Politeness $politeness = Politeness::Polite,
    ) {
    }

    /**
     * @param string                              $action     where the form is sent
     * @param string                              $field      the name the choice is sent under: `dice[die]`, `dice[count]`, `dice[modifier]`
     * @param ?array{name: string, value: string} $token      a hidden field the application checks, such as its CSRF token
     * @param ?PoolResult                         $result     the roll the form was answered with, announced
     * @param ?string                             $name       the roller's name, said before that roll
     * @param ?string                             $politeness polite or assertive; the configured one when null
     * @param ?string                             $id         what the identifiers of the form start with, distinct for each form of a page;
     *                                                        `ID_PREFIX` and a random suffix when null
     * @param ?string                             $locale     the language of the whole form, written in its `lang`; that of the page when null
     * @param list<string>                        $texts      the words of the lists, `2L[coin,gem]`, to translate in a live roll
     *
     * @throws InvalidChoice when the identifier does not match `ID_PATTERN`
     */
    #[AsTwigFunction('accessible_dice', needsEnvironment: true, isSafe: ['html'])]
    public function form(Environment $twig, string $action, string $field = 'dice', ?array $token = null, ?PoolResult $result = null, ?string $name = null, ?string $politeness = null, ?string $id = null, ?string $locale = null, array $texts = []): string
    {
        return $twig->render(self::TEMPLATE, ['dice' => $this->view($action, $field, $token, $result, $name, $politeness, $id, $locale, $texts)]);
    }

    /**
     * What the form draws. Each form drawn without an identifier gets its own, so that two forms of a page never share
     * the identifiers their labels and descriptions point to.
     *
     * @param ?array{name: string, value: string} $token
     * @param list<string>                        $texts
     *
     * @return array{action: string, locale: ?string, field: string, token: ?array{name: string, value: string}, id: string, choices: list<array{name: string, notation: string, label: string, faces: list<array{id: string, label: string, description: string, value: ?int, shape: ?string, color: ?string, image: ?string}>}>, most: int, politeness: string, announcement: string, labels: array<string, array<string, string>>, texts: array<array-key, string>, sentences: array<string, string>}
     *
     * @throws InvalidChoice when the identifier does not match `ID_PATTERN`
     */
    public function view(string $action, string $field = 'dice', ?array $token = null, ?PoolResult $result = null, ?string $name = null, ?string $politeness = null, ?string $id = null, ?string $locale = null, array $texts = []): array
    {
        $id ??= self::ID_PREFIX.sodium_bin2hex(random_bytes(4));

        if (1 !== preg_match(self::ID_PATTERN, $id)) {
            throw InvalidChoice::because(\sprintf('The identifiers of a form start with a letter, then up to 63 letters, digits, "_" or "-"; "%s" does not.', $id));
        }

        return [
            'action' => $action,
            'locale' => $locale,
            'field' => $field,
            'token' => $token,
            'id' => $id,
            'choices' => array_map(static fn (DieChoice $choice): array => [
                'name' => $choice->name,
                'notation' => $choice->notation,
                'label' => $choice->label,
                'faces' => array_map(static fn (FaceDescription $face): array => (array) $face, $choice->faces),
            ], $this->dice->choices($locale)),
            'most' => $this->dice->most(),
            'politeness' => (null === $politeness ? $this->politeness : Politeness::from($politeness))->value,
            'announcement' => $result instanceof PoolResult ? $this->announcer->announce($result, $name, $locale) : '',
            'labels' => $this->describer->labels($locale),
            'texts' => $this->describer->texts($texts, $locale),
            'sentences' => array_map(fn (string $key): string => $this->words->word($key, [], $locale), self::SENTENCES),
        ];
    }

    #[AsTwigFunction('accessible_dice_announcement')]
    public function announcement(PoolResult $result, ?string $name = null, ?string $locale = null): string
    {
        return $this->announcer->announce($result, $name, $locale);
    }

    #[AsTwigFunction('accessible_dice_line')]
    public function line(PoolResult $result, ?string $locale = null): string
    {
        return $this->announcer->line($result, $locale);
    }

    /**
     * @return list<FaceDescription>
     */
    #[AsTwigFunction('accessible_dice_faces')]
    public function faces(string $die, ?string $locale = null): array
    {
        return $this->describer->describe($die, $locale);
    }
}
