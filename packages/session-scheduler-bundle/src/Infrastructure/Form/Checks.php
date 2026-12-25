<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * The refusals of the forms, said in the translation domain of the bundle.
 *
 * @internal
 */
final class Checks
{
    public const string DOMAIN = 'tilttek_session_scheduler';

    private function __construct()
    {
    }

    public static function refuse(ExecutionContextInterface $context, string $path, string $message): void
    {
        $context->buildViolation($message)->atPath($path)->setTranslationDomain(self::DOMAIN)->addViolation();
    }
}
