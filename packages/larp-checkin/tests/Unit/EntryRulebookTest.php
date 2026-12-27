<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use Phil\Checkin\CheckpointId;
use Phil\Checkin\Credential;
use Phil\CheckinBundle\Infrastructure\Rules\CheckpointRules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes;
use Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules;
use Tilttek\LarpCheckin\EntryDesk;
use Tilttek\LarpCheckin\EntryRefusal;
use Tilttek\LarpCheckin\EntryRulebook;
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\Game;

#[CoversClass(EntryRulebook::class)]
#[CoversClass(EntryDesk::class)]
#[CoversClass(RulebookAdmissionRules::class)]
#[CoversClass(LarpCredentialAttributes::class)]
final class EntryRulebookTest extends TestCase
{
    public function testARulebookGuardsTheCheckpointsItNames(): void
    {
        $gate = EntryRules::open()->withRulesQuiz()->withWaiver();
        $rulebook = EntryRulebook::empty()->with('gate', $gate)->with('wolves-camp', EntryRules::open()->withFactions('Wolves'));

        self::assertSame(['gate', 'wolves-camp'], $rulebook->checkpoints());
        self::assertSame($gate, $rulebook->rulesOf(CheckpointId::of('gate')));
        self::assertSame($gate->expression(), $rulebook->ruleFor(CheckpointId::of('gate')));
        self::assertNull($rulebook->ruleFor(CheckpointId::of('parking')));
        self::assertNull($rulebook->rulesOf(CheckpointId::of('parking')));
        self::assertSame(['wolves-camp'], $rulebook->without('gate')->checkpoints());
        self::assertSame(['gate', 'wolves-camp'], $rulebook->without('parking')->checkpoints());
        self::assertSame([], EntryRulebook::empty()->checkpoints());
    }

    public function testRulesGivenAgainReplaceThoseOfTheCheckpoint(): void
    {
        $rulebook = EntryRulebook::empty()->with('gate', EntryRules::open())->with('tent', EntryRules::open())->with('gate', EntryRules::open()->withAdult());

        self::assertSame(['gate', 'tent'], $rulebook->checkpoints());
        self::assertTrue($rulebook->rulesOf(CheckpointId::of('gate'))?->adult);
    }

    public function testAnInvalidCheckpointNameIsRefusedAtThePlaceGiven(): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('checkpoint: A checkpoint identifier is 1 to 64 letters, digits, ".", "_", ":" or "-".');

        EntryRulebook::empty()->with('main gate', EntryRules::open());
    }

    public function testARulebookGuardsAHundredCheckpointsAtMost(): void
    {
        $rulebook = EntryRulebook::empty();

        for ($i = 1; $i <= EntryRulebook::MAX_CHECKPOINTS; ++$i) {
            $rulebook = $rulebook->with('c'.$i, EntryRules::open());
        }

        self::assertCount(100, $rulebook->checkpoints());
        self::assertCount(100, $rulebook->with('c100', EntryRules::open()->withAdult())->checkpoints());

        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('checkpoint: a rulebook guards 100 checkpoints at most.');

        $rulebook->with('c101', EntryRules::open());
    }

    public function testARulebookWrittenBackReadsBackWithNumericNames(): void
    {
        $rulebook = EntryRulebook::empty()->with('12', EntryRules::open()->withRoles(Role::Staff))->with('gate', EntryRules::open()->withRulesQuiz());
        $stored = $rulebook->toArray();

        self::assertSame(['version' => 1, 'checkpoints' => [
            ['checkpoint' => '12', 'rules' => ['rules_quiz' => false, 'waiver' => false, 'adult' => false, 'roles' => ['staff'], 'factions' => null]],
            ['checkpoint' => 'gate', 'rules' => ['rules_quiz' => true, 'waiver' => false, 'adult' => false, 'roles' => null, 'factions' => null]],
        ]], $stored);
        self::assertSame(['12', 'gate'], $rulebook->checkpoints());
        self::assertEquals($rulebook, EntryRulebook::fromArray($stored));
        $decoded = json_decode((string) json_encode($stored), true, 16, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertSame($stored, EntryRulebook::fromArray($decoded)->toArray());
    }

    /**
     * A JSON column gives the keys back in an order of its own: jsonb by their length, then by their bytes.
     */
    public function testARulebookIsReadWhateverTheOrderOfItsKeys(): void
    {
        $rulebook = EntryRulebook::empty()->with('gate', EntryRules::open()->withRulesQuiz()->withFactions('Wolves'));

        self::assertEquals($rulebook, EntryRulebook::fromArray(['checkpoints' => [
            ['rules' => ['adult' => false, 'roles' => null, 'waiver' => false, 'factions' => ['Wolves'], 'rules_quiz' => true], 'checkpoint' => 'gate'],
        ], 'version' => 1]));
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badForms(): iterable
    {
        $rules = EntryRules::open()->toArray();

        yield 'no version' => [['checkpoints' => []], 'rulebook: a map of version 1 and checkpoints.'];
        yield 'another version' => [['version' => 2, 'checkpoints' => []], 'rulebook: a map of version 1 and checkpoints.'];
        yield 'version as text' => [['version' => '1', 'checkpoints' => []], 'rulebook: a map of version 1 and checkpoints.'];
        yield 'checkpoints not a list' => [['version' => 1, 'checkpoints' => 'gate'], 'checkpoints: a list of checkpoints and their entry rules.'];
        yield 'checkpoints a map' => [['version' => 1, 'checkpoints' => ['gate' => $rules]], 'checkpoints: a list of checkpoints and their entry rules.'];
        yield 'entry not a map' => [['version' => 1, 'checkpoints' => ['gate']], 'checkpoints[0]: a map of checkpoint and rules.'];
        yield 'entry without rules' => [['version' => 1, 'checkpoints' => [['checkpoint' => 'gate']]], 'checkpoints[0]: a map of checkpoint and rules.'];
        yield 'name not a text' => [['version' => 1, 'checkpoints' => [['checkpoint' => 12, 'rules' => $rules]]], 'checkpoints[0]: a map of checkpoint and rules.'];
        yield 'rules not a map' => [['version' => 1, 'checkpoints' => [['checkpoint' => 'gate', 'rules' => true]]], 'checkpoints[0]: a map of checkpoint and rules.'];
        yield 'bad name' => [['version' => 1, 'checkpoints' => [['checkpoint' => 'gate', 'rules' => $rules], ['checkpoint' => 'a b', 'rules' => $rules]]], 'checkpoints[1].checkpoint: A checkpoint identifier'];
        yield 'bad rules' => [['version' => 1, 'checkpoints' => [['checkpoint' => 'gate', 'rules' => ['other' => true] + $rules]]], 'checkpoints[0].rules: a map of rules_quiz'];
        yield 'name twice' => [['version' => 1, 'checkpoints' => [['checkpoint' => 'gate', 'rules' => $rules], ['checkpoint' => 'gate', 'rules' => $rules]]], 'checkpoints[1].checkpoint: a checkpoint named once.'];
    }

    /**
     * @param array<mixed> $stored
     */
    #[DataProvider('badForms')]
    public function testAFormARulebookDoesNotWriteIsRefused(array $stored, string $message): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains($message);

        EntryRulebook::fromArray($stored);
    }

    public function testTheBundleAdmitsWhomTheDeskDoesNotRefuse(): void
    {
        $game = new Game();
        $game->pass('member:ana');
        $game->pass('member:dee');

        $rulebook = EntryRulebook::empty()
            ->with('gate', EntryRules::open()->withRulesQuiz()->withWaiver())
            ->with('wolves-camp', EntryRules::open()->withRulesQuiz()->withFactions('Wolves'))
            ->with('team-tent', EntryRules::open()->withRoles(Role::Staff))
            ->with('tavern', EntryRules::open()->withAdult());
        $rules = new CheckpointRules(new RulebookAdmissionRules($rulebook), $game->clock, new LarpCredentialAttributes($game->attributes()));
        $desk = new EntryDesk($rulebook, $game->attributes());

        foreach (['ticket-ana', 'ticket-ben', 'ticket-cid', 'ticket-dee', 'ticket-zed'] as $credential) {
            foreach (['gate', 'wolves-camp', 'team-tent', 'tavern', 'parking'] as $checkpoint) {
                self::assertSame(
                    [] === $desk->refusals($credential, CheckpointId::of($checkpoint)),
                    $rules->admits(CheckpointId::of($checkpoint), Credential::of($credential)),
                    $credential.' at '.$checkpoint,
                );
            }
        }

        self::assertSame([], $desk->refusals('ticket-ana', CheckpointId::of('wolves-camp')));
        self::assertSame([EntryRefusal::RulesQuiz], $desk->refusals('ticket-ben', CheckpointId::of('gate')));
        self::assertSame([EntryRefusal::RulesQuiz, EntryRefusal::Faction], $desk->refusals('ticket-ben', CheckpointId::of('wolves-camp')));
        self::assertSame([EntryRefusal::RulesQuiz, EntryRefusal::Waiver], $desk->refusals('ticket-cid', CheckpointId::of('gate')));
        self::assertSame([EntryRefusal::Faction], $desk->refusals('ticket-dee', CheckpointId::of('wolves-camp')));
        self::assertSame([EntryRefusal::Role], $desk->refusals('ticket-ana', CheckpointId::of('team-tent')));
        self::assertSame([EntryRefusal::UnknownParticipant], $desk->refusals('ticket-zed', CheckpointId::of('tavern')));
        self::assertSame([], $desk->refusals('ticket-zed', CheckpointId::of('parking')));
    }
}
