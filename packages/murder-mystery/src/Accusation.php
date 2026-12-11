<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Override;
use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;
use Tilttek\PuzzleBuilder\Answer\Verdict;
use Tilttek\PuzzleBuilder\Contract\AnswerCheck;
use Tilttek\PuzzleBuilder\Exception\InvalidAnswer;

/**
 * Who did it, and, when the script asks, with what and why. As the solution of a mystery, it checks the accusations of
 * the guests on the server, as the tilttek/puzzle-builder check of the final puzzle; it never shows itself to them.
 */
final readonly class Accusation implements AnswerCheck
{
    private const string SEPARATOR = '|';

    /**
     * @param string      $culprit the character who did it
     * @param string|null $weapon  the weapon, when the script asks for it
     * @param string|null $motive  the motive, when the script asks for it
     *
     * @throws InvalidMystery when an identifier is out of its shape
     */
    public function __construct(
        public string $culprit,
        public ?string $weapon = null,
        public ?string $motive = null,
    ) {
        Guard::identifier($culprit, 'a culprit');

        if (null !== $weapon) {
            Guard::identifier($weapon, 'a weapon');
        }

        if (null !== $motive) {
            Guard::identifier($motive, 'a motive');
        }
    }

    /**
     * Reads a guess written by guess(): the culprit, the weapon and the motive, the last two possibly empty.
     *
     * @throws InvalidAnswer when the guess is not three parts, or names no culprit
     */
    public static function fromGuess(string $guess): self
    {
        $parts = explode(self::SEPARATOR, $guess);

        if (3 !== \count($parts)) {
            throw new InvalidAnswer('An accusation names a culprit, a weapon and a motive, separated by "|".');
        }

        [$culprit, $weapon, $motive] = $parts;

        try {
            return new self($culprit, '' === $weapon ? null : $weapon, '' === $motive ? null : $motive);
        } catch (InvalidMystery $invalidMystery) {
            throw new InvalidAnswer($invalidMystery->getMessage(), previous: $invalidMystery);
        }
    }

    /** The accusation as the guess tilttek/puzzle-builder checks. */
    public function guess(): string
    {
        return implode(self::SEPARATOR, [$this->culprit, $this->weapon ?? '', $this->motive ?? '']);
    }

    /**
     * Correct when the guess names the culprit and every part the solution asks; partial when it names the culprit
     * only; wrong otherwise. Each part is compared in constant time, so that the time taken tells nothing.
     */
    #[Override]
    public function check(string $guess): Verdict
    {
        $accused = self::fromGuess($guess);

        if (!hash_equals($this->culprit, $accused->culprit)) {
            return Verdict::wrong();
        }

        if ($this->matches($this->weapon, $accused->weapon) && $this->matches($this->motive, $accused->motive)) {
            return Verdict::correct();
        }

        return Verdict::partial('The culprit is right; the weapon or the motive is not.');
    }

    private function matches(?string $asked, ?string $given): bool
    {
        return null === $asked || hash_equals($asked, $given ?? '');
    }
}
