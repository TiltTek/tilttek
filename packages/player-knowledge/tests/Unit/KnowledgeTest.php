<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Tilttek\PlayerKnowledge\Event\KnowerForgotten;
use Tilttek\PlayerKnowledge\Event\RevelationRetracted;
use Tilttek\PlayerKnowledge\Event\SecretChanged;
use Tilttek\PlayerKnowledge\Event\SecretRecorded;
use Tilttek\PlayerKnowledge\Event\SecretRemoved;
use Tilttek\PlayerKnowledge\Event\SecretRevealed;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Exception\KnowledgeConflict;
use Tilttek\PlayerKnowledge\Exception\KnowledgeRefused;
use Tilttek\PlayerKnowledge\Exception\SecretNotFound;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\Means;
use Tilttek\PlayerKnowledge\Origin;
use Tilttek\PlayerKnowledge\Perspective;
use Tilttek\PlayerKnowledge\Revelation;
use Tilttek\PlayerKnowledge\Secret;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;
use Tilttek\PlayerKnowledge\Tests\Unit\Fixture\Observed;

#[CoversClass(Knowledge::class)]
#[CoversClass(SecretNotFound::class)]
#[CoversClass(KnowledgeRefused::class)]
#[CoversClass(SecretRecorded::class)]
#[CoversClass(SecretChanged::class)]
#[CoversClass(SecretRemoved::class)]
#[CoversClass(SecretRevealed::class)]
#[CoversClass(RevelationRetracted::class)]
#[CoversClass(KnowerForgotten::class)]
final class KnowledgeTest extends TestCase
{
    private InMemoryKnowledgeStore $store;

    private Observed $observed;

    private Knowledge $knowledge;

    private DateTimeImmutable $at;

    protected function setUp(): void
    {
        $this->store = new InMemoryKnowledgeStore();
        $this->observed = new Observed();
        $this->knowledge = new Knowledge($this->store, $this->observed);
        $this->at = new DateTimeImmutable('2026-11-29 20:00');
    }

    public function testItRecordsASecretRevealedToNobody(): void
    {
        $origin = new Origin('wiki-block', 'block-12');
        $secret = $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul', $origin);

        self::assertSame(1, $secret->version);
        self::assertSame($origin, $secret->origin);
        self::assertSame($secret, $this->knowledge->secret('ghoul'));
        self::assertSame([$secret], $this->knowledge->secrets('c1'));
        self::assertSame([], $this->knowledge->whoKnows('ghoul'));
        self::assertEquals([new SecretRecorded('ghoul', 'c1')], $this->observed->events);
        self::assertNull($this->knowledge->record('vault', 'c1', 'The vault')->origin);
    }

    public function testItRefusesASecretOfAKeptIdentifier(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(KnowledgeConflict::class);

        $this->knowledge->record('ghoul', 'c2', 'Another');
    }

    public function testACampaignHoldsFiveThousandSecrets(): void
    {
        foreach (range(1, Knowledge::MAX_SECRETS - 1) as $index) {
            $this->store->save(new Secret('s'.$index, 'c1', 'Secret'));
        }

        $this->knowledge->record('last', 'c1', 'Last');
        $this->knowledge->record('elsewhere', 'c2', 'Elsewhere');

        $this->expectException(KnowledgeRefused::class);
        $this->expectExceptionMessageIsOrContains('The campaign c1 holds 5000 secrets already.');

        $this->knowledge->record('one-more', 'c1', 'One more');
    }

    public function testItChecksTheSecretBeforeCountingTheCampaign(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The title of a secret is');

        $this->knowledge->record('ghoul', 'c1', '');
    }

    public function testItSaysWhenNoSecretHasTheIdentifier(): void
    {
        $this->expectException(SecretNotFound::class);
        $this->expectExceptionMessageIsOrContains('No secret has the identifier heir.');

        $this->knowledge->secret('heir');
    }

    public function testItRetitlesASecret(): void
    {
        $origin = new Origin('wiki-block', 'block-12');
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul', $origin);
        $this->observed->clear();

        $secret = $this->knowledge->retitle('ghoul', 'The duke');

        self::assertSame('The duke', $secret->title);
        self::assertSame($origin, $secret->origin);
        self::assertSame(2, $secret->version);
        self::assertEquals([new SecretChanged('ghoul', 'c1')], $this->observed->events);

        $moved = $this->knowledge->retitle('ghoul', 'The duke', new Origin('handout', 'letter'));
        self::assertSame('handout', $moved->origin?->kind);
        self::assertSame(3, $moved->version);
        self::assertCount(2, $this->observed->events);
    }

    public function testARetitleThatChangesNothingKeepsAndTellsNothing(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul', new Origin('wiki-block', 'block-12'));
        $this->knowledge->record('vault', 'c1', 'The vault');

        $this->observed->clear();

        self::assertSame(1, $this->knowledge->retitle('ghoul', 'The duke is a ghoul')->version);
        self::assertSame(1, $this->knowledge->retitle('ghoul', 'The duke is a ghoul', new Origin('wiki-block', 'block-12'))->version);
        self::assertSame(1, $this->knowledge->retitle('vault', 'The vault')->version);
        self::assertSame([], $this->observed->events);

        self::assertSame(2, $this->knowledge->retitle('vault', 'The vault', new Origin('handout', 'map'))->version);
    }

    public function testItRemovesASecretWithItsRevelations(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $this->observed->clear();

        $this->knowledge->remove('ghoul');

        self::assertSame([], $this->knowledge->secrets('c1'));
        self::assertSame([], $this->store->revelationsIn('c1'));
        self::assertEquals([new SecretRemoved('ghoul', 'c1')], $this->observed->events);
    }

    public function testItRefusesToRemoveAnUnknownSecret(): void
    {
        $this->expectException(SecretNotFound::class);

        $this->knowledge->remove('heir');
    }

    public function testItRevealsASecretToKnowers(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->observed->clear();

        $kept = $this->knowledge->reveal('ghoul', [Knower::character('wren'), Knower::player('bo')], $this->at, 'gm', Means::Discovered, 'session-4');

        self::assertEquals([
            new Revelation('ghoul', 'c1', Knower::character('wren'), $this->at, 'gm', Means::Discovered, 'session-4'),
            new Revelation('ghoul', 'c1', Knower::player('bo'), $this->at, 'gm', Means::Discovered, 'session-4'),
        ], $kept);
        self::assertSame($kept, $this->store->revelationsOf('ghoul'));
        self::assertEquals([new SecretRevealed('ghoul', 'c1', ['character:wren', 'player:bo'], Means::Discovered)], $this->observed->events);
    }

    public function testARevelationIsToldByTheGameMasterByDefault(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $kept = $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm');

        self::assertSame(Means::Told, $kept[0]->means);
        self::assertNull($kept[0]->session);
        self::assertNull($kept[0]->from);
    }

    public function testAKnowerKeepsTheirFirstRevelation(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $first = $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');
        $this->observed->clear();

        $kept = $this->knowledge->reveal('ghoul', [Knower::character('wren'), Knower::character('ash'), Knower::character('ash')], $this->at->modify('+1 day'), 'gm', Means::Handout);

        self::assertCount(1, $kept);
        self::assertSame('character:ash', $kept[0]->knower->key());
        self::assertSame([$first[0], $kept[0]], $this->store->revelationsOf('ghoul'));
        self::assertEquals([new SecretRevealed('ghoul', 'c1', ['character:ash'], Means::Handout)], $this->observed->events);
    }

    public function testARevelationToKnowersWhoAllKnowItKeepsAndTellsNothing(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::allPlayers()], $this->at, 'gm');

        $this->observed->clear();

        self::assertSame([], $this->knowledge->reveal('ghoul', [Knower::allPlayers()], $this->at, 'gm'));
        self::assertSame([], $this->observed->events);
    }

    public function testItRefusesToRevealToNobody(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('A secret is revealed to 1 to 500 knowers at once.');

        $this->knowledge->reveal('ghoul', [], $this->at, 'gm');
    }

    public function testItRevealsToFiveHundredKnowersAtOnce(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $knowers = array_map(static fn (int $index): Knower => Knower::character('c'.$index), range(1, Knowledge::MAX_KNOWERS));

        self::assertCount(Knowledge::MAX_KNOWERS, $this->knowledge->reveal('ghoul', $knowers, $this->at, 'gm'));

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('A secret is revealed to 1 to 500 knowers at once.');

        $this->knowledge->reveal('ghoul', [...$knowers, Knower::character('one-more')], $this->at, 'gm');
    }

    public function testItRefusesARevelationSharedWithoutACharacter(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('A secret is shared by share(), which names the character who shares it.');

        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm', Means::Shared);
    }

    public function testItRefusesToRevealAnUnknownSecret(): void
    {
        $this->expectException(SecretNotFound::class);

        $this->knowledge->reveal('heir', [Knower::character('wren')], $this->at, 'gm');
    }

    public function testItChecksTheMemberEvenWhenEveryKnowerKnowsAlready(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of the member who revealed a secret is');

        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm@example.org');
    }

    public function testItChecksTheSessionEvenWhenEveryKnowerKnowsAlready(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a session is');

        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm', session: 'session 4');
    }

    public function testACharacterSharesASecretItKnows(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $this->observed->clear();
        $later = $this->at->modify('+2 days');

        $this->knowledge->share('ghoul', 'wren', ['ash', 'ash', 'bo'], $later, 'ana', 'session-5');

        self::assertEquals([
            new Revelation('ghoul', 'c1', Knower::character('ash'), $later, 'ana', Means::Shared, 'session-5', 'wren'),
            new Revelation('ghoul', 'c1', Knower::character('bo'), $later, 'ana', Means::Shared, 'session-5', 'wren'),
        ], \array_slice($this->knowledge->whoKnows('ghoul'), 1));
        self::assertEquals([new SecretRevealed('ghoul', 'c1', ['character:ash', 'character:bo'], Means::Shared)], $this->observed->events);

        $this->knowledge->share('ghoul', 'ash', ['cy'], $later, 'ana');
        self::assertNull($this->knowledge->whoKnows('ghoul')[3]->session);
    }

    public function testSharingTellsThePlayerNothingOfWhatTheOthersKnew(): void
    {
        self::assertSame('void', (string) new ReflectionMethod(Knowledge::class, 'share')->getReturnType(), 'What share() returns would differ for a character who knew the secret already.');

        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren'), Knower::character('ash')], $this->at, 'gm');

        $this->observed->clear();

        $this->knowledge->share('ghoul', 'wren', ['ash'], $this->at->modify('+1 day'), 'ana');

        self::assertSame([], $this->observed->events);
        self::assertEquals($this->at, $this->knowledge->whoKnows('ghoul')[1]->at);
    }

    public function testACharacterSharesWhatEveryCharacterWasTold(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at, 'gm');

        $this->knowledge->share('ghoul', 'wren', ['ash'], $this->at, 'ana');

        self::assertTrue($this->knowledge->snapshot('c1', Perspective::inCharacter('ash'))->knows('ghoul'));
    }

    public function testACharacterCannotShareWhatOnlyItsPlayerKnows(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::player('ana'), Knower::allPlayers(), Knower::character('ash')], $this->at, 'gm');

        $this->expectException(KnowledgeRefused::class);
        $this->expectExceptionMessageIsOrContains('The character wren does not know the secret ghoul.');

        $this->knowledge->share('ghoul', 'wren', ['bo'], $this->at, 'ana');
    }

    public function testACharacterCannotShareWithItself(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $this->expectException(KnowledgeRefused::class);
        $this->expectExceptionMessageIsOrContains('The character wren shares the secret ghoul with itself.');

        $this->knowledge->share('ghoul', 'wren', ['ash', 'wren'], $this->at, 'ana');
    }

    public function testItRefusesToShareWithNobody(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $this->expectException(InvalidKnowledge::class);

        $this->knowledge->share('ghoul', 'wren', [], $this->at, 'ana');
    }

    public function testItRefusesTooManyCharactersBeforeReadingAnyOfThem(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $characters = [...array_map(static fn (int $n): string => 'c'.$n, range(1, Knowledge::MAX_KNOWERS)), 'out@of-shape'];

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('A secret is revealed to 1 to 500 knowers at once.');

        $this->knowledge->share('ghoul', 'wren', $characters, $this->at, 'ana');
    }

    public function testItRefusesTooManyCharactersBeforeAskingWhatTheSharerKnows(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('A secret is revealed to 1 to 500 knowers at once.');

        $this->knowledge->share('ghoul', 'wren', array_fill(0, Knowledge::MAX_KNOWERS + 1, 'ash'), $this->at, 'ana');
    }

    public function testItRefusesToShareWithACharacterOutOfItsShape(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a character is');

        $this->knowledge->share('ghoul', 'wren', ['ash@example.org'], $this->at, 'ana');
    }

    public function testItRefusesASharerOutOfItsShape(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a character is');

        $this->knowledge->share('ghoul', '*', ['ash'], $this->at, 'ana');
    }

    public function testItRefusesToShareAnUnknownSecret(): void
    {
        $this->expectException(SecretNotFound::class);

        $this->knowledge->share('heir', 'wren', ['ash'], $this->at, 'ana');
    }

    public function testItRetractsARevelation(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren'), Knower::allPlayers()], $this->at, 'gm');

        $this->observed->clear();

        $this->knowledge->retract('ghoul', Knower::character('wren'));

        self::assertSame(['player:*'], array_map(static fn (Revelation $revelation): string => $revelation->knower->key(), $this->knowledge->whoKnows('ghoul')));
        self::assertEquals([new RevelationRetracted('ghoul', 'c1', 'character:wren')], $this->observed->events);
    }

    public function testItRefusesToRetractARevelationNeverMade(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');

        $this->expectException(KnowledgeRefused::class);
        $this->expectExceptionMessageIsOrContains('The secret ghoul was never revealed to character:*.');

        $this->knowledge->retract('ghoul', Knower::allCharacters());
    }

    public function testItRefusesToRetractFromAnUnknownSecret(): void
    {
        $this->expectException(SecretNotFound::class);

        $this->knowledge->retract('heir', Knower::allCharacters());
    }

    public function testItForgetsACharacterInEveryCampaign(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->record('heir', 'c2', 'The heir');
        $this->knowledge->reveal('ghoul', [Knower::character('wren'), Knower::player('wren')], $this->at, 'gm');
        $this->knowledge->reveal('heir', [Knower::character('wren')], $this->at, 'gm');

        $this->observed->clear();

        self::assertSame(2, $this->knowledge->forget(Knower::character('wren')));
        self::assertEquals([new KnowerForgotten('character:wren', 2)], $this->observed->events);
        self::assertSame(['player:wren'], array_map(static fn (Revelation $revelation): string => $revelation->knower->key(), $this->knowledge->whoKnows('ghoul')));

        self::assertSame(0, $this->knowledge->forget(Knower::character('wren')));
        self::assertCount(1, $this->observed->events);
    }

    public function testItRefusesToForgetEveryone(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('Forgetting is for one character or one player; the revelations to everyone go with each secret.');

        $this->knowledge->forget(Knower::allPlayers());
    }

    public function testItSaysWhoKnowsASecretTheEarliestFirst(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('late')], $this->at->modify('+1 day'), 'gm');
        $this->knowledge->reveal('ghoul', [Knower::character('early'), Knower::character('same')], $this->at, 'gm');

        self::assertSame(['character:early', 'character:same', 'character:late'], $this->knowers($this->knowledge->whoKnows('ghoul')));
    }

    public function testItRefusesToSayWhoKnowsAnUnknownSecret(): void
    {
        $this->expectException(SecretNotFound::class);

        $this->knowledge->whoKnows('heir');
    }

    public function testThePageOfACharacterListsWhatItLearnedByDate(): void
    {
        $this->campaign();

        $learned = $this->knowledge->learned('c1', Perspective::inCharacter('wren'));

        self::assertSame(['vault', 'ghoul'], $this->secretsOf($learned));
        self::assertSame('character:*', $learned[0]->knower->key());
        self::assertSame('character:wren', $learned[1]->knower->key());
        self::assertEquals($this->at->modify('+1 hour'), $learned[1]->at);
    }

    public function testThePageKeepsTheFirstRevelationOfASecretANarrowerKnowerHeardBeforeEveryone(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');
        $this->knowledge->reveal('ghoul', [Knower::allCharacters()], $this->at->modify('+1 day'), 'gm');

        $learned = $this->knowledge->learned('c1', Perspective::inCharacter('wren'));

        self::assertCount(1, $learned);
        self::assertSame('character:wren', $learned[0]->knower->key());
        self::assertEquals($this->at, $learned[0]->at);
    }

    public function testThePageOfAPlayerAtTheTableAddsWhatTheyKnowOutOfCharacter(): void
    {
        $this->campaign();

        self::assertSame(['vault', 'ghoul', 'heir'], $this->secretsOf($this->knowledge->learned('c1', Perspective::atTable('wren', 'ana'))));
        self::assertSame(['heir', 'ghoul'], $this->secretsOf($this->knowledge->learned('c1', Perspective::player('ana'))));
        self::assertSame(['vault'], $this->secretsOf($this->knowledge->learned('c1', Perspective::inCharacter('bo'))));
    }

    public function testTheGameMasterReadsEveryRevelationOfTheCampaign(): void
    {
        $this->campaign();

        self::assertSame(['vault', 'ghoul', 'heir'], $this->secretsOf($this->knowledge->learned('c1', Perspective::gameMaster())));
        self::assertSame(['elsewhere'], $this->secretsOf($this->knowledge->learned('c2', Perspective::gameMaster())));
        self::assertSame([], $this->knowledge->learned('c3', Perspective::gameMaster()));
    }

    public function testASnapshotKnowsWhatItsPerspectiveLearned(): void
    {
        $this->campaign();

        $wren = $this->knowledge->snapshot('c1', Perspective::inCharacter('wren'));
        self::assertSame('c1', $wren->campaign);
        self::assertFalse($wren->everything);
        self::assertSame(['vault', 'ghoul'], $wren->secrets());
        self::assertEquals($this->at->modify('+1 hour'), $wren->since('ghoul'));
        self::assertEquals($this->at, $wren->since('vault'));
        self::assertFalse($wren->knows('heir'));
        self::assertFalse($wren->knows('crypt'));
    }

    public function testTheSnapshotOfTheGameMasterHoldsEverySecretOfTheCampaign(): void
    {
        $this->campaign();

        $master = $this->knowledge->snapshot('c1', Perspective::gameMaster());

        self::assertTrue($master->everything);
        self::assertSame(['ghoul', 'vault', 'heir', 'crypt'], $master->secrets());
        self::assertNull($master->since('ghoul'));
    }

    public function testItSaysWhatAPlayerKnowsThatTheirCharacterDoesNot(): void
    {
        $this->campaign();
        $this->knowledge->reveal('crypt', [Knower::allPlayers()], $this->at->modify('-1 day'), 'gm');

        self::assertSame(['crypt', 'heir'], $this->knowledge->outOfCharacter('c1', 'wren', 'ana'));
        self::assertSame(['crypt'], $this->knowledge->outOfCharacter('c1', 'bo', 'cy'));
    }

    public function testItRefusesACampaignOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is');

        $this->knowledge->learned('', Perspective::gameMaster());
    }

    public function testItRefusesTheSnapshotOfACampaignOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is');

        $this->knowledge->snapshot('', Perspective::gameMaster());
    }

    public function testItWorksWithoutAnObserver(): void
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $knowledge->reveal('ghoul', [Knower::character('wren')], $this->at, 'gm');

        self::assertTrue($knowledge->snapshot('c1', Perspective::inCharacter('wren'))->knows('ghoul'));
    }

    /**
     * Four secrets: the vault told to every character at 20:00, the ghoul found by Wren at 21:00 (and seen again by
     * every player's eyes later, out of character, not counted twice), the heir known to Ana out of character, the
     * crypt known to nobody; the heir of another campaign told to Wren.
     */
    private function campaign(): void
    {
        $this->knowledge->record('ghoul', 'c1', 'The duke is a ghoul');
        $this->knowledge->record('vault', 'c1', 'The vault');
        $this->knowledge->record('heir', 'c1', 'The heir');
        $this->knowledge->record('crypt', 'c1', 'The crypt');
        $this->knowledge->record('elsewhere', 'c2', 'Elsewhere');
        $this->knowledge->reveal('ghoul', [Knower::character('wren')], $this->at->modify('+1 hour'), 'gm', Means::Discovered);
        $this->knowledge->reveal('ghoul', [Knower::player('ana')], $this->at->modify('+3 hours'), 'gm');
        $this->knowledge->reveal('vault', [Knower::allCharacters()], $this->at, 'gm');
        $this->knowledge->reveal('heir', [Knower::player('ana')], $this->at->modify('+2 hours'), 'gm');
        $this->knowledge->reveal('elsewhere', [Knower::character('wren')], $this->at, 'gm');
    }

    /**
     * @param list<Revelation> $revelations
     *
     * @return list<string>
     */
    private function secretsOf(array $revelations): array
    {
        return array_map(static fn (Revelation $revelation): string => $revelation->secret, $revelations);
    }

    /**
     * @param list<Revelation> $revelations
     *
     * @return list<string>
     */
    private function knowers(array $revelations): array
    {
        return array_map(static fn (Revelation $revelation): string => $revelation->knower->key(), $revelations);
    }
}
