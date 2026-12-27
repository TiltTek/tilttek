<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Form;

use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Seat;

/**
 * The constraints of the forms, said in the translation domain of the bundle.
 *
 * @internal
 */
final class Checks
{
    public const string DOMAIN = 'tilttek_play_log';

    private function __construct()
    {
    }

    /**
     * A place as the library takes it: one line, without invisible characters.
     */
    public static function place(): Callback
    {
        return new Callback(static function (mixed $value, ExecutionContextInterface $context): void {
            if (null === $value) {
                return;
            }

            try {
                if (\is_string($value)) {
                    new Play('play', 'game', 'member', [new Seat()], place: $value);

                    return;
                }
            } catch (InvalidPlay) {
                // Said below, in the language of the page.
            }

            $context->buildViolation('invalid.place')->setTranslationDomain(self::DOMAIN)->addViolation();
        });
    }

    public static function refuse(ExecutionContextInterface $context, string $path, string $message): void
    {
        $context->buildViolation($message)->atPath($path)->setTranslationDomain(self::DOMAIN)->addViolation();
    }
}
