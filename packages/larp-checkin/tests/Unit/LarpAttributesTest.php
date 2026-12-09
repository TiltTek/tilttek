<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use Override;
use Phil\Checkin\CheckpointId;
use Phil\Checkin\Credential;
use Phil\CheckinBundle\Application\Contract\CredentialAttributes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes;
use Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules;
use Tilttek\LarpCheckin\EntryRulebook;
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\LarpAttributes;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\Game;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;

#[CoversClass(LarpAttributes::class)]
#[CoversClass(LarpCredentialAttributes::class)]
#[CoversClass(RulebookAdmissionRules::class)]
final class LarpAttributesTest extends TestCase
{
    public function testAParticipantIsDescribed(): void
    {
        $game = new Game();
        $game->pass('member:ana');

        self::assertSame([
            'known' => true,
            'participant' => 'member:ana',
            'role' => 'player',
            'faction' => 'Wolves',
            'adult' => true,
            'waiver' => true,
            'rules_quiz' => true,
        ], $game->attributes()->of('ticket-ana'));
        self::assertSame(['known' => true, 'participant' => 'member:cid', 'role' => 'npc', 'faction' => null, 'adult' => false, 'waiver' => false, 'rules_quiz' => false], $game->attributes()->of('ticket-cid'));
    }

    public function testACredentialOfNoOneHasEveryKey(): void
    {
        self::assertSame(
            ['known' => false, 'participant' => null, 'role' => null, 'faction' => null, 'adult' => false, 'waiver' => false, 'rules_quiz' => false],
            new Game()->attributes()->of('ticket-zed'),
        );
    }

    public function testTheQuizIsReadForEachParticipant(): void
    {
        $game = new Game();
        $game->pass('member:ben');

        self::assertTrue($game->attributes()->of('ticket-ben')['rules_quiz']);
        self::assertFalse($game->attributes()->of('ticket-ana')['rules_quiz']);
    }

    public function testAnUnknownQuizIsRefused(): void
    {
        $game = new Game();

        $this->expectException(RulesQuizRefused::class);

        new LarpAttributes($game->roster, $game->quizzes, 'combat')->of('ticket-ana');
    }

    public function testTheBundleReadsThemUnderTheLibrarysKey(): void
    {
        $game = new Game();

        self::assertSame('larp', LarpCredentialAttributes::KEY);
        self::assertSame(['larp' => $game->attributes()->of('ticket-dee')], new LarpCredentialAttributes($game->attributes())->of(Credential::of('ticket-dee')));
    }

    public function testTheAttributesOfAnotherServiceAreKeptBesideButNotUnderTheLibrarysKey(): void
    {
        $game = new Game();
        $others = new class implements CredentialAttributes {
            #[Override]
            public function of(Credential $credential): array
            {
                return ['product' => 'weekend', 'larp' => 'overwritten'];
            }
        };
        $attributes = new LarpCredentialAttributes($game->attributes(), $others)->of(Credential::of('ticket-dee'));

        self::assertSame('weekend', $attributes['product']);
        self::assertIsArray($attributes['larp']);
        self::assertSame('staff', $attributes['larp']['role']);
        self::assertSame(['product', 'larp'], array_keys($attributes));
    }

    public function testTheBundleReadsTheRulesOfTheRulebook(): void
    {
        $rulebook = EntryRulebook::empty()->with('gate', EntryRules::open()->withWaiver());
        $rules = new RulebookAdmissionRules($rulebook);

        self::assertSame($rulebook->ruleFor(CheckpointId::of('gate')), $rules->ruleFor(CheckpointId::of('gate')));
        self::assertNull($rules->ruleFor(CheckpointId::of('parking')));
    }
}
