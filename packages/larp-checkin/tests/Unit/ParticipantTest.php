<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Names;
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\Store\InMemoryRoster;

#[CoversClass(Participant::class)]
#[CoversClass(Names::class)]
#[CoversClass(InMemoryRoster::class)]
final class ParticipantTest extends TestCase
{
    public function testAParticipantKeepsWhatTheRulesRead(): void
    {
        $participant = Participant::of('ticket-1', 'member:1', Role::Staff, "L'Ordre des Loups", true, true);

        self::assertSame('ticket-1', $participant->credentialId);
        self::assertSame('member:1', $participant->participantId);
        self::assertSame(Role::Staff, $participant->role);
        self::assertSame("L'Ordre des Loups", $participant->faction);
        self::assertTrue($participant->adult);
        self::assertTrue($participant->waiver);
    }

    public function testAParticipantIsAPlayerWithoutFactionNorWaiverByDefault(): void
    {
        $participant = Participant::of('ticket-1', 'member:1');

        self::assertSame(Role::Player, $participant->role);
        self::assertNull($participant->faction);
        self::assertFalse($participant->adult);
        self::assertFalse($participant->waiver);
    }

    /**
     * @return iterable<string, array{string, string, ?string, string}>
     */
    public static function refused(): iterable
    {
        yield 'empty credential' => ['', 'member:1', null, 'A credential identifier is 1 to 128 printable ASCII characters without spaces.'];
        yield 'credential with a space' => ['ticket 1', 'member:1', null, 'A credential identifier is 1 to 128 printable ASCII characters without spaces.'];
        yield 'credential too long' => [str_repeat('a', 129), 'member:1', null, 'A credential identifier is 1 to 128 printable ASCII characters without spaces.'];
        yield 'participant with a newline' => ['ticket-1', "member:1\n", null, 'A participant identifier is 1 to 128 printable ASCII characters without spaces.'];
        yield 'faction with a quote' => ['ticket-1', 'member:1', 'The "Wolves"', 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'faction with a backslash' => ['ticket-1', 'member:1', 'Wol\\ves', 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'faction ending with a space' => ['ticket-1', 'member:1', 'Wolves ', 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'faction beginning with a dash' => ['ticket-1', 'member:1', '-Wolves', 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'empty faction' => ['ticket-1', 'member:1', '', 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'faction too long' => ['ticket-1', 'member:1', str_repeat('a', 41), 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
        yield 'faction ending with a newline' => ['ticket-1', 'member:1', "Wolves\n", 'A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.'];
    }

    #[DataProvider('refused')]
    public function testANameOutOfItsShapeIsRefused(string $credential, string $participant, ?string $faction, string $message): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains($message);

        Participant::of($credential, $participant, Role::Player, $faction);
    }

    public function testTheLongestNamesAreKept(): void
    {
        $participant = Participant::of(str_repeat('a', 128), str_repeat('b', 128), Role::Player, 'É'.str_repeat('a', 38).'9');

        self::assertSame(128, \strlen($participant->credentialId));
        self::assertSame(40, mb_strlen((string) $participant->faction));
        self::assertSame('W', Participant::of('t', 'p', Role::Player, 'W')->faction);
        self::assertSame('Les Loups-Gris_2.0', Participant::of('t', 'p', Role::Player, 'Les Loups-Gris_2.0')->faction);
    }

    public function testARosterFindsAParticipantByCredential(): void
    {
        $ana = Participant::of('ticket-ana', 'member:ana');
        $ben = Participant::of('ticket-ben', 'member:ben');
        $roster = new InMemoryRoster($ana, $ben);

        self::assertSame($ana, $roster->find('ticket-ana'));
        self::assertNull($roster->find('ticket-cid'));
        self::assertSame([$ana, $ben], $roster->all());
    }

    public function testARosterRefusesACredentialTwice(): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('The roster holds the credential "ticket-ana" or the participant "member:ben" twice.');

        new InMemoryRoster(Participant::of('ticket-ana', 'member:ana'), Participant::of('ticket-ana', 'member:ben'));
    }

    public function testARosterRefusesAParticipantTwice(): void
    {
        $this->expectException(InvalidLarpCheckin::class);

        new InMemoryRoster(Participant::of('ticket-ana', 'member:ana'), Participant::of('ticket-ben', 'member:ana'));
    }
}
