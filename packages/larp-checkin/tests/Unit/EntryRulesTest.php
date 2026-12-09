<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use Phil\CheckinBundle\Infrastructure\Rules\CheckpointRules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Tilttek\LarpCheckin\EntryRefusal;
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Role;

#[CoversClass(EntryRules::class)]
#[CoversClass(EntryRefusal::class)]
final class EntryRulesTest extends TestCase
{
    public function testOpenRulesAskForACredentialOfTheGameOnly(): void
    {
        $rules = EntryRules::open();

        self::assertSame("attributes['larp']['known'] === true", $rules->expression());
        self::assertFalse($rules->rulesQuiz);
        self::assertFalse($rules->waiver);
        self::assertFalse($rules->adult);
        self::assertNull($rules->roles);
        self::assertNull($rules->factions);
        self::assertSame([], $rules->refusals(self::larp()));
        self::assertSame([EntryRefusal::UnknownParticipant], $rules->refusals(['known' => false]));
        self::assertSame([EntryRefusal::UnknownParticipant], $rules->refusals([]));
    }

    public function testEveryRequirementIsAConditionOfTheRule(): void
    {
        $rules = EntryRules::open()->withRulesQuiz()->withWaiver()->withAdult()->withRoles(Role::Player, Role::Staff)->withFactions('Wolves', "L'Ordre");

        self::assertSame(
            "attributes['larp']['known'] === true and attributes['larp']['rules_quiz'] === true and attributes['larp']['waiver'] === true"
            ." and attributes['larp']['adult'] === true and attributes['larp']['role'] in [\"player\", \"staff\"]"
            ." and attributes['larp']['faction'] in [\"Wolves\", \"L'Ordre\"]",
            $rules->expression(),
        );
        self::assertNull(CheckpointRules::lint($rules->expression()));
        self::assertSame([Role::Player, Role::Staff], $rules->roles);
        self::assertSame(['Wolves', "L'Ordre"], $rules->factions);
    }

    public function testEachWithGivesNewRulesAndKeepsTheOthers(): void
    {
        $open = EntryRules::open();
        $rules = $open->withFactions('Wolves')->withRoles(Role::Player)->withAdult()->withWaiver()->withRulesQuiz();

        self::assertNotSame($open, $rules);
        self::assertSame("attributes['larp']['known'] === true", $open->expression());
        self::assertSame(['rules_quiz' => true, 'waiver' => true, 'adult' => true, 'roles' => ['player'], 'factions' => ['Wolves']], $rules->toArray());
        self::assertSame(['rules_quiz' => false, 'waiver' => true, 'adult' => false, 'roles' => null, 'factions' => null], $open->withWaiver()->toArray());
        self::assertSame(['rules_quiz' => false, 'waiver' => false, 'adult' => true, 'roles' => null, 'factions' => null], $open->withAdult()->toArray());
        self::assertSame(['rules_quiz' => true, 'waiver' => false, 'adult' => false, 'roles' => null, 'factions' => null], $open->withRulesQuiz()->toArray());
    }

    public function testRefusalsNameEachRequirementMissedInOrder(): void
    {
        $rules = EntryRules::open()->withRulesQuiz()->withWaiver()->withAdult()->withRoles(Role::Player)->withFactions('Wolves');

        self::assertSame([], $rules->refusals(self::larp()));
        self::assertSame(
            [EntryRefusal::RulesQuiz, EntryRefusal::Waiver, EntryRefusal::Adult, EntryRefusal::Role, EntryRefusal::Faction],
            $rules->refusals(['known' => true, 'participant' => 'member:1', 'role' => 'npc', 'faction' => null, 'adult' => false, 'waiver' => false, 'rules_quiz' => false]),
        );
        self::assertSame([EntryRefusal::RulesQuiz, EntryRefusal::Waiver, EntryRefusal::Adult, EntryRefusal::Role, EntryRefusal::Faction], $rules->refusals(['known' => true]));
        self::assertSame([EntryRefusal::Faction], $rules->refusals(['faction' => 'Ravens'] + self::larp()));
        self::assertSame([EntryRefusal::RulesQuiz], $rules->refusals(['rules_quiz' => 1] + self::larp()));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function participants(): iterable
    {
        yield 'everything' => [self::larp()];
        yield 'unknown' => [['known' => false, 'participant' => null, 'role' => null, 'faction' => null, 'adult' => false, 'waiver' => false, 'rules_quiz' => false]];
        yield 'quiz to take' => [['rules_quiz' => false] + self::larp()];
        yield 'no waiver' => [['waiver' => false] + self::larp()];
        yield 'minor' => [['adult' => false] + self::larp()];
        yield 'npc' => [['role' => 'npc'] + self::larp()];
        yield 'staff' => [['role' => 'staff'] + self::larp()];
        yield 'ravens' => [['faction' => 'Ravens'] + self::larp()];
        yield 'no faction' => [['faction' => null] + self::larp()];
    }

    /**
     * @param array<string, mixed> $larp
     */
    #[DataProvider('participants')]
    public function testTheExpressionAdmitsExactlyWhomTheRefusalsLetThrough(array $larp): void
    {
        $language = new ExpressionLanguage();
        $all = [
            EntryRules::open(),
            EntryRules::open()->withRulesQuiz(),
            EntryRules::open()->withWaiver()->withAdult(),
            EntryRules::open()->withRoles(Role::Player, Role::NonPlayer),
            EntryRules::open()->withFactions('Wolves'),
            EntryRules::open()->withRulesQuiz()->withWaiver()->withAdult()->withRoles(Role::Staff)->withFactions('Wolves', 'Ravens'),
        ];

        foreach ($all as $rules) {
            self::assertSame([] === $rules->refusals($larp), $language->evaluate($rules->expression(), ['attributes' => ['larp' => $larp]]));
        }
    }

    public function testRulesWrittenBackReadBack(): void
    {
        $rules = EntryRules::open()->withRulesQuiz()->withRoles(Role::NonPlayer)->withFactions('Wolves', 'Ravens');

        self::assertEquals($rules, EntryRules::fromArray($rules->toArray()));
        self::assertEquals(EntryRules::open(), EntryRules::fromArray(EntryRules::open()->toArray()));
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badForms(): iterable
    {
        $good = ['rules_quiz' => false, 'waiver' => false, 'adult' => false, 'roles' => null, 'factions' => null];

        yield 'missing key' => [['rules_quiz' => false], 'rules: a map of rules_quiz, waiver, adult, roles, factions, in this order.'];
        yield 'keys out of order' => [['waiver' => false] + $good, 'rules: a map of rules_quiz, waiver, adult, roles, factions, in this order.'];
        yield 'extra key' => [$good + ['other' => 1], 'rules: a map of rules_quiz, waiver, adult, roles, factions, in this order.'];
        yield 'quiz not a boolean' => [array_replace($good, ['rules_quiz' => 1]), 'rules.rules_quiz: true or false.'];
        yield 'waiver not a boolean' => [array_replace($good, ['waiver' => 'yes']), 'rules.waiver: true or false.'];
        yield 'adult not a boolean' => [array_replace($good, ['adult' => null]), 'rules.adult: true or false.'];
        yield 'roles not a list' => [array_replace($good, ['roles' => 'player']), 'rules.roles: a list of roles, or null.'];
        yield 'roles a map' => [array_replace($good, ['roles' => ['a' => 'player']]), 'rules.roles: a list of roles, or null.'];
        yield 'unknown role' => [array_replace($good, ['roles' => ['player', 'god']]), 'rules.roles[1]: one of player, npc, staff.'];
        yield 'role not a text' => [array_replace($good, ['roles' => [1]]), 'rules.roles[0]: one of player, npc, staff.'];
        yield 'no role' => [array_replace($good, ['roles' => []]), 'rules.roles: A checkpoint admits at least one role, each named once.'];
        yield 'role twice' => [array_replace($good, ['roles' => ['npc', 'npc']]), 'rules.roles: A checkpoint admits at least one role, each named once.'];
        yield 'factions not a list' => [array_replace($good, ['factions' => 'Wolves']), 'rules.factions: a list of faction names, or null.'];
        yield 'factions a map' => [array_replace($good, ['factions' => ['a' => 'Wolves']]), 'rules.factions: a list of faction names, or null.'];
        yield 'faction not a text' => [array_replace($good, ['factions' => ['Wolves', 2]]), 'rules.factions: a list of faction names, or null.'];
        yield 'faction with a quote' => [array_replace($good, ['factions' => ['"']]), 'rules.factions: A faction is 1 to 40'];
        yield 'no faction' => [array_replace($good, ['factions' => []]), 'rules.factions: A checkpoint admits 1 to 20 factions, each named once.'];
    }

    /**
     * @param array<mixed> $stored
     */
    #[DataProvider('badForms')]
    public function testAFormRulesDoNotWriteIsRefused(array $stored, string $message): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains($message);

        EntryRules::fromArray($stored);
    }

    public function testThePlaceOfARefusalIsTheOneGiven(): void
    {
        $this->expectExceptionMessageIsOrContains('checkpoints[2].rules.waiver: true or false.');

        EntryRules::fromArray(['rules_quiz' => false, 'waiver' => 0, 'adult' => false, 'roles' => null, 'factions' => null], 'checkpoints[2].rules');
    }

    public function testRolesAreNamedOnceAndAtLeastOnce(): void
    {
        try {
            EntryRules::open()->withRoles();
            self::fail('No role is refused.');
        } catch (InvalidLarpCheckin $invalidLarpCheckin) {
            self::assertSame('A checkpoint admits at least one role, each named once.', $invalidLarpCheckin->getMessage());
        }

        $this->expectException(InvalidLarpCheckin::class);

        EntryRules::open()->withRoles(Role::Player, Role::Staff, Role::Player);
    }

    public function testFactionsAreBounded(): void
    {
        $twenty = array_map(static fn (int $i): string => 'F'.$i, range(1, 20));

        self::assertCount(20, EntryRules::open()->withFactions(...$twenty)->factions ?? []);

        foreach ([[], [...$twenty, 'F21'], ['Wolves', 'Wolves']] as $factions) {
            try {
                EntryRules::open()->withFactions(...$factions);
                self::fail('The factions are refused.');
            } catch (InvalidLarpCheckin $invalid) {
                self::assertSame('A checkpoint admits 1 to 20 factions, each named once.', $invalid->getMessage());
            }
        }
    }

    public function testARuleLongerThanTheBundleEvaluatesIsRefused(): void
    {
        self::assertSame(CheckpointRules::MAX_LENGTH, EntryRules::MAX_LENGTH);

        $long = array_map(static fn (int $i): string => str_pad('F'.$i, 40, 'x'), range(1, 18));
        $rules = EntryRules::open()->withRulesQuiz()->withWaiver()->withAdult()->withRoles(...Role::cases());

        $fits = $rules->withFactions(...\array_slice($long, 0, 13));
        self::assertLessThanOrEqual(EntryRules::MAX_LENGTH, \strlen($fits->expression()));

        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('An entry rule is written in 1000 bytes at most: name fewer or shorter factions.');

        $rules->withFactions(...$long);
    }

    public function testARuleOfExactlyTheLongestLengthIsKept(): void
    {
        $rules = EntryRules::open()->withRulesQuiz()->withWaiver()->withAdult()->withRoles(...Role::cases());
        $found = null;

        for ($count = 1; $count <= EntryRules::MAX_FACTIONS && !$found instanceof EntryRules; ++$count) {
            for ($last = 1; $last <= 40 && !$found instanceof EntryRules; ++$last) {
                $factions = array_map(static fn (int $i): string => str_pad('F'.$i, 40, 'x'), range(1, $count - 1));
                $factions[] = str_repeat('L', $last);

                try {
                    $candidate = $rules->withFactions(...$factions);
                } catch (InvalidLarpCheckin) {
                    continue;
                }

                if (EntryRules::MAX_LENGTH === \strlen($candidate->expression())) {
                    $found = $candidate;
                }
            }
        }

        self::assertInstanceOf(EntryRules::class, $found);
        self::assertSame(EntryRules::MAX_LENGTH, \strlen($found->expression()));
    }

    public function testNamedRolesAndFactionsAreKeptAsLists(): void
    {
        self::assertSame([Role::Staff], EntryRules::open()->withRoles(...['first' => Role::Staff])->roles);
        self::assertSame(['Wolves'], EntryRules::open()->withFactions(...['first' => 'Wolves'])->factions);
    }

    public function testEveryRefusalIsExplained(): void
    {
        $explained = [];

        foreach (EntryRefusal::cases() as $refusal) {
            $explained[$refusal->value] = $refusal->explain();
        }

        self::assertSame([
            'unknown_participant' => 'This credential is not registered for the game.',
            'rules_quiz' => 'The rules quiz is not passed on the current rules.',
            'waiver' => 'The waiver is not signed.',
            'adult' => 'This checkpoint admits adults only.',
            'role' => 'This checkpoint does not admit this role.',
            'faction' => 'This checkpoint does not admit this faction.',
        ], $explained);
    }

    /**
     * @return array<string, mixed>
     */
    private static function larp(): array
    {
        return ['known' => true, 'participant' => 'member:1', 'role' => 'player', 'faction' => 'Wolves', 'adult' => true, 'waiver' => true, 'rules_quiz' => true];
    }
}
