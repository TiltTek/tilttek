<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use DateTimeZone;
use Phil\Listings\Criterion;
use Phil\Listings\Title;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\TableTemplate;
use Tilttek\LookingForGroup\Values;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(TableTemplate::class)]
#[CoversClass(TableDetails::class)]
#[CoversClass(Values::class)]
#[UsesClass(Seats::class)]
#[UsesClass(PostKind::class)]
#[UsesClass(Availability::class)]
#[UsesClass(WeeklySlot::class)]
#[UsesClass(InvalidPost::class)]
final class TableTemplateTest extends TestCase
{
    public function testDetailsHaveNoFormatNorTemplateUnlessSaid(): void
    {
        $details = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2));

        self::assertNull($details->format);
        self::assertNull($details->template);
        self::assertNull($details->criteria()->get('lfg.format'));
        self::assertNull($details->criteria()->get('lfg.template'));
    }

    public function testTheFormatAndTemplateBecomeCriteria(): void
    {
        $details = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2), format: GameFormat::Campaign, template: 'aspects-weekly');

        self::assertSame(GameFormat::Campaign, $details->format);
        self::assertSame('aspects-weekly', $details->template);
        self::assertSame(['lfg.kind', 'lfg.system', 'lfg.language', 'lfg.seats', 'lfg.beginners', 'lfg.format', 'lfg.template'], array_map(static fn (Criterion $criterion): string => $criterion->name, $details->criteria()->all()));
        self::assertSame(['campaign'], $details->criteria()->get('lfg.format')?->choices);
        self::assertSame(['aspects-weekly'], $details->criteria()->get('lfg.template')?->choices);
    }

    public function testATemplateKeyIsALowercaseKeyOfSixtyFourCharactersAtMost(): void
    {
        self::assertSame(str_repeat('a', 64), Values::templateKey(str_repeat('a', 64)));
        self::assertSame('0.a_b-c', Values::templateKey('0.a_b-c'));

        foreach (['', str_repeat('a', 65), 'Intro', '-intro', 'intro one'] as $key) {
            try {
                Values::templateKey($key);
                self::fail(\sprintf('The key "%s" was kept.', $key));
            } catch (InvalidPost $invalidPost) {
                self::assertSame(\sprintf('A table template is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "%s" is not one.', $key), $invalidPost->getMessage());
            }
        }
    }

    public function testDetailsRefuseAnInvalidTemplateKey(): void
    {
        $this->expectException(InvalidPost::class);

        new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2), template: 'Intro');
    }

    public function testATemplateGivesItsDetailsWithItsKey(): void
    {
        $evening = Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:00')]);
        $details = new TableDetails(PostKind::Table, ['fate-core'], ['fr', 'en'], Seats::of(4), true, [SafetyTool::OpenDoor], $evening, GameFormat::Campaign);
        $template = new TableTemplate('aspects', Title::of('Aspects every Thursday'), $details);

        $posted = $template->details();

        self::assertSame('aspects', $template->key);
        self::assertSame('Aspects every Thursday', $template->title->value);
        self::assertSame($details, $template->details);
        self::assertSame('aspects', $posted->template);
        self::assertSame(PostKind::Table, $posted->kind);
        self::assertSame(['fate-core'], $posted->systems);
        self::assertSame(['fr', 'en'], $posted->languages);
        self::assertSame(4, $posted->seats->count);
        self::assertTrue($posted->forBeginners);
        self::assertSame([SafetyTool::OpenDoor], $posted->safetyTools);
        self::assertSame($evening, $posted->availability);
        self::assertSame(GameFormat::Campaign, $posted->format);
    }

    public function testATemplatePostedAtOtherTimesKeepsTheRest(): void
    {
        $template = TableTemplate::introductory('intro', Title::of('First steps'), 'srd-5.2', ['fr'], Seats::of(5));
        $saturday = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(6, '13:00', '17:00')]);

        self::assertNull($template->details()->availability);
        self::assertSame($saturday, $template->details($saturday)->availability);

        $sunday = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(7, '13:00', '17:00')]);
        $weekly = TableTemplate::introductory('weekly', Title::of('Weekly'), 'srd-5.2', ['fr'], Seats::of(5), $saturday);
        self::assertSame($sunday, $weekly->details($sunday)->availability);
    }

    public function testTheIntroductoryTemplateIsAOneShotForBeginnersWithLimitsAndAWayToStop(): void
    {
        $saturday = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(6, '13:00', '17:00')]);

        $template = TableTemplate::introductory('intro', Title::of('First steps'), 'srd-5.2', ['fr', 'en'], Seats::of(5), $saturday);

        self::assertSame(PostKind::Table, $template->details->kind);
        self::assertSame(['srd-5.2'], $template->details->systems);
        self::assertSame(['fr', 'en'], $template->details->languages);
        self::assertSame(5, $template->details->seats->count);
        self::assertTrue($template->details->forBeginners);
        self::assertSame([SafetyTool::LinesAndVeils, SafetyTool::XCard], $template->details->safetyTools);
        self::assertSame($saturday, $template->details->availability);
        self::assertSame(GameFormat::OneShot, $template->details->format);
    }

    public function testATemplateOfPlayersIsRefused(): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains('A table template describes a table, not players.');

        new TableTemplate('players', Title::of('Us'), new TableDetails(PostKind::Players, ['fate-core'], ['fr'], Seats::of(2)));
    }

    public function testATemplateWithAnInvalidKeyIsRefused(): void
    {
        $this->expectException(InvalidPost::class);

        new TableTemplate('Not a key', Title::of('Us'), new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2)));
    }
}
