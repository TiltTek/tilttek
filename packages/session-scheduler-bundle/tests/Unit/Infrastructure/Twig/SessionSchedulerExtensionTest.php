<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Twig;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionLine;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\TitlePrecision;
use Tilttek\SessionSchedulerBundle\Infrastructure\Twig\KitComponents;
use Tilttek\SessionSchedulerBundle\Infrastructure\Twig\SessionSchedulerExtension;

#[CoversClass(KitComponents::class)]
#[CoversClass(SessionSchedulerExtension::class)]
final class SessionSchedulerExtensionTest extends TestCase
{
    public function testAComponentIsNamedAfterItsDirectory(): void
    {
        foreach (['' => 'Alert:Title', '/' => 'Alert:Title', 'ui' => 'ui:Alert:Title', '/design/ui/' => 'design:ui:Alert:Title'] as $directory => $name) {
            self::assertSame($name, new KitComponents($directory)->name('Alert:Title'));
            self::assertSame($name, $this->extension('en', $directory)->kit('Alert:Title'));
        }
    }

    public function testADateIsWrittenInItsZoneAndTheLanguageOfThePage(): void
    {
        $moment = new DateTimeImmutable('2027-03-06 00:00 UTC')->setTimezone(new DateTimeZone('America/Toronto'));
        $words = static fn (string $text): string => str_replace(["\u{202F}", "\u{A0}"], ' ', $text);
        $english = $this->extension('en');
        $french = $this->extension('fr');

        self::assertSame(['Friday, March 5, 2027 at 7:00 PM', 'Friday, March 5, 2027', 'Eastern Time'], [$words($english->moment($moment)), $words($english->day($moment)), $english->zone($moment)]);
        self::assertSame(['vendredi 5 mars 2027 à 19:00', 'vendredi 5 mars 2027'], [$words($french->moment($moment)), $words($french->day($moment))]);
        self::assertSame('GMT+02:00', $english->zone(new DateTimeImmutable('2027-03-05 19:00 +02:00')));
    }

    public function testATitleSaysNoMoreThanItNeedsTo(): void
    {
        $words = static fn (string $text): string => str_replace(["\u{202F}", "\u{A0}"], ' ', $text);
        $english = $this->extension('en');

        self::assertSame('Sunday, November 7, 2027', $english->title($this->line(TitlePrecision::Day)));
        self::assertSame('Sunday, November 7, 2027 at 1:30 AM', $words($english->title($this->line(TitlePrecision::Time))));
        self::assertSame('Sunday, November 7, 2027 at 1:30 AM (GMT-5)', $words($english->title($this->line(TitlePrecision::Offset))));
        self::assertSame('dimanche 7 novembre 2027 à 01:30 (UTC−5)', $words($this->extension('fr')->title($this->line(TitlePrecision::Offset))));
    }

    private function line(TitlePrecision $precision): SessionLine
    {
        $startsAt = new DateTimeImmutable('2027-11-07 06:30 UTC')->setTimezone(new DateTimeZone('America/Toronto'));

        return new SessionLine('s', 'series', 'The crypt', $startsAt, $startsAt, 'planned', false, false, true, 'Gail', false, null, true, false, false, 0, 2, 1, $precision, 1);
    }

    private function extension(string $locale, string $directory = ''): SessionSchedulerExtension
    {
        $translator = new IdentityTranslator();
        $translator->setLocale($locale);

        return new SessionSchedulerExtension(new KitComponents($directory), $translator);
    }
}
