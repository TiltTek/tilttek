<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure;

use Override;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Infrastructure\Privacy\GameNightPrivacy;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;

#[CoversClass(GameNightPrivacy::class)]
final class GameNightPrivacyTest extends TestCase
{
    use ClockSensitiveTrait;

    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        self::mockTime();
        $this->site = new Site(Database::sqlite());
    }

    public function testTheExportOfAMemberNamesNobodyElse(): void
    {
        $this->site->night('signed', ['bob', 'ada', 'cleo'], at: '2027-03-23 19:00 UTC');
        $this->site->nights->propose('signed', ['azul', 'chess']);
        $this->site->nights->vote('signed', 'ada', 'azul');
        $this->site->nights->vote('signed', 'bob', 'chess');
        $this->site->nights->seat('signed', 'ada', 'first');
        $this->site->night('waiting', ['bob', 'cleo'], at: '2027-03-22 19:00 UTC');
        $this->site->nights->register('waiting', 'ada', true);
        $this->site->night('led', ['bob'], at: '2027-03-21 19:00 UTC');
        $this->site->nights->addTable('led', new Table('second', 2, 'azul', 'ada'));
        $this->site->nights->addTable('led', new Table('third', 2, null, 'ada'));
        $this->site->nights->addTable('led', new Table('fourth', 2, 'chess', 'bob'));
        $this->site->night('hosted', ['cleo'], host: 'ada');
        $this->site->nights->cancel('hosted');
        $this->site->night('others', ['cleo']);

        $export = $this->privacy()->export(DataSubject::fromString('ada'));
        $night = ['id' => 'hosted', 'starts_at' => '2027-03-20T19:00:00+00:00', 'ends_at' => '2027-03-20T22:00:00+00:00', 'venue' => 'club', 'status' => 'cancelled', 'hosted_by_them' => true, 'tables_led' => [], 'sign_up' => null];
        $other = ['status' => 'published', 'hosted_by_them' => false] + $night;
        self::assertSame(['nights'], array_keys($export));
        self::assertEqualsCanonicalizing([
            $night,
            ['id' => 'led', 'starts_at' => '2027-03-21T19:00:00+00:00', 'ends_at' => '2027-03-21T22:00:00+00:00', 'tables_led' => [['table' => 'second', 'game' => 'azul'], ['table' => 'third', 'game' => null]]] + $other,
            ['id' => 'waiting', 'starts_at' => '2027-03-22T19:00:00+00:00', 'ends_at' => '2027-03-22T22:00:00+00:00', 'sign_up' => ['guest' => true, 'status' => 'waitlisted', 'table' => null, 'vote' => null]] + $other,
            ['id' => 'signed', 'starts_at' => '2027-03-23T19:00:00+00:00', 'ends_at' => '2027-03-23T22:00:00+00:00', 'sign_up' => ['guest' => false, 'status' => 'confirmed', 'table' => 'first', 'vote' => 'azul']] + $other,
        ], $export['nights']);

        foreach (['bob', 'cleo', 'hal'] as $member) {
            self::assertStringNotContainsString($member, json_encode($export, \JSON_THROW_ON_ERROR));
        }
    }

    public function testTheExportReadsPastItsFirstPage(): void
    {
        for ($number = 0; $number < 101; ++$number) {
            $this->site->night('night-'.$number, ['ada']);
        }

        $nights = $this->privacy()->export(DataSubject::fromString('ada'))['nights'] ?? null;
        self::assertIsArray($nights);
        self::assertTrue(array_is_list($nights));
        self::assertEqualsCanonicalizing(array_map(static fn (int $number): string => 'night-'.$number, range(0, 100)), array_column($nights, 'id'));
    }

    public function testTheErasureLeavesNothingOfTheMember(): void
    {
        $this->site->night(members: ['ada', 'bob']);
        $report = $this->privacy()->erase(DataSubject::fromString('ada'));

        self::assertEquals(['tilttek_game_night_night' => 'redacted', 'tilttek_game_night_table' => 'redacted', 'tilttek_game_night_registration' => 'deleted'], array_map(static fn (ErasureEffect $effect): string => $effect->value, $report->effects));
        self::assertSame('tilttek_game_night', $report->module->value);
        self::assertSame('tilttek_game_night', $this->privacy()->module()->value);
        self::assertSame([[], ['+bob']], [$this->privacy()->export(DataSubject::fromString('ada')), $this->site->members()]);
    }

    public function testASubjectThatIsNoMemberHasNothingHere(): void
    {
        $this->site->night(members: ['ada']);
        $subject = DataSubject::fromString('ada@example.com');

        self::assertSame([], $this->privacy()->export($subject));
        self::assertSame('tilttek_game_night', $this->privacy()->erase($subject)->module->value);
        self::assertSame(['+ada'], $this->site->members());
    }

    private function privacy(): GameNightPrivacy
    {
        return new GameNightPrivacy($this->site->rows, $this->site->forgetter);
    }
}
