<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Twig;

use DateTimeImmutable;
use IntlDateFormatter;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionLine;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\TitlePrecision;
use Twig\Attribute\AsTwigFunction;

/**
 * The functions of the templates.
 */
final readonly class SessionSchedulerExtension
{
    public function __construct(
        private KitComponents $kit,
        private TranslatorInterface $translator,
    ) {
    }

    #[AsTwigFunction('session_scheduler_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }

    /**
     * A date and its time in its own time zone, that of the series, in the language of the page.
     */
    #[AsTwigFunction('session_scheduler_moment')]
    public function moment(DateTimeImmutable $moment): string
    {
        return $this->format($moment, IntlDateFormatter::SHORT);
    }

    #[AsTwigFunction('session_scheduler_day')]
    public function day(DateTimeImmutable $moment): string
    {
        return $this->format($moment, IntlDateFormatter::NONE);
    }

    /**
     * When a session is, for its title: the day, with the time when its campaign has another session that day, and the
     * offset when a change of clocks repeats that time.
     */
    #[AsTwigFunction('session_scheduler_title')]
    public function title(SessionLine $session): string
    {
        return match ($session->precision) {
            TitlePrecision::Day => $this->day($session->startsAt),
            TitlePrecision::Time => $this->moment($session->startsAt),
            TitlePrecision::Offset => \sprintf('%s (%s)', $this->moment($session->startsAt), $this->pattern($session->startsAt, 'O')),
        };
    }

    /**
     * The name of the time zone of a date, such as "Eastern Time".
     */
    #[AsTwigFunction('session_scheduler_zone')]
    public function zone(DateTimeImmutable $moment): string
    {
        return $this->pattern($moment, 'vvvv');
    }

    private function pattern(DateTimeImmutable $moment, string $pattern): string
    {
        $text = new IntlDateFormatter($this->translator->getLocale(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $moment->getTimezone(), null, $pattern)->format($moment);

        return false === $text ? $moment->getTimezone()->getName() : $text;
    }

    private function format(DateTimeImmutable $moment, int $time): string
    {
        $text = new IntlDateFormatter($this->translator->getLocale(), IntlDateFormatter::FULL, $time, $moment->getTimezone())->format($moment);

        return false === $text ? $moment->format('Y-m-d H:i') : $text;
    }
}
