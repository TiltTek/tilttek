<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\Exception\CampaignNotFound;
use Tilttek\InCharacterMail\Exception\InvalidMail;
use Tilttek\InCharacterMail\Exception\LetterNotFound;
use Tilttek\InCharacterMail\Exception\MailConflict;
use Tilttek\InCharacterMail\Exception\NotAllowed;
use Tilttek\InCharacterMail\InCharacterMail;
use Tilttek\InCharacterMail\Interception;
use Tilttek\InCharacterMail\Letter;
use Tilttek\InCharacterMail\LetterStatus;
use Tilttek\InCharacterMail\LetterView;
use Tilttek\InCharacterMail\Store\InMemoryMailStore;

#[CoversClass(InCharacterMail::class)]
#[CoversClass(InMemoryMailStore::class)]
#[CoversClass(MailConflict::class)]
#[CoversClass(NotAllowed::class)]
#[CoversClass(CampaignNotFound::class)]
#[CoversClass(LetterNotFound::class)]
final class InCharacterMailTest extends TestCase
{
    private InMemoryMailStore $store;

    private InCharacterMail $mail;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryMailStore();
        $this->mail = new InCharacterMail($this->store, [new ShiftCipher()]);
        $this->mail->createCampaign(new Campaign('c', 'gm', 'The long winter', 10));

        foreach (['a', 'b', 'd'] as $member) {
            $this->mail->enrol(new Correspondent('c', $member, 'sheet-'.$member, 'Hero '.$member), 'gm');
        }
    }

    public function testACampaignIsCreatedNewAndOnce(): void
    {
        self::assertEquals(new Campaign('c', 'gm', 'The long winter', 10, revision: 1), $this->mail->campaign('c'));
        $this->conflict(fn (): mixed => $this->mail->createCampaign(new Campaign('c', 'other', 'Again')), 'A campaign "c" already exists.');
        $this->invalid(fn (): mixed => $this->mail->createCampaign(new Campaign('new', 'gm', 'New', revision: 1)), 'A campaign is created new, never saved before.');
        $this->fails(fn (): mixed => $this->mail->campaign('none'), CampaignNotFound::class, 'No campaign "none".');
        self::assertNull($this->store->campaign('new'));
    }

    public function testTheDaysOfTheCampaignOnlyGoForward(): void
    {
        self::assertSame(10, $this->mail->advanceTo('c', 10, 'gm')->today);
        $moved = $this->mail->advanceTo('c', 12, 'gm');

        self::assertSame([12, 3], [$moved->today, $moved->revision]);
        self::assertEquals($moved, $this->mail->campaign('c'));
        $this->conflict(fn (): mixed => $this->mail->advanceTo('c', 11, 'gm'), 'The campaign "c" is on day 12: its days only go forward.');
        $this->denied(fn (): mixed => $this->mail->advanceTo('c', 13, 'a'), 'Only the game master of "c" does this.');
        $this->invalid(fn (): mixed => $this->mail->advanceTo('c', Campaign::MAX_DAY + 1, 'gm'), 'The day of a campaign is between -100000000 and 100000000.');
        $this->conflict(function (): void { $this->store->saveCampaign(new Campaign('c', 'gm', 'Stale', 20, revision: 3)); }, 'The campaign "c" has changed since it was read: reload it and try again.');
    }

    public function testTheGameMasterEnrolsTheCorrespondents(): void
    {
        self::assertSame(['a', 'b', 'd'], array_map(static fn (Correspondent $correspondent): string => $correspondent->member, $this->mail->correspondents('c')));
        self::assertSame([], $this->mail->correspondents('other'));
        $this->denied(fn (): mixed => $this->mail->enrol(new Correspondent('c', 'e', 'sheet-e', 'E'), 'a'), 'Only the game master of "c" does this.');
        $this->conflict(fn (): mixed => $this->mail->enrol(new Correspondent('c', 'gm', 'sheet-gm', 'Boss'), 'gm'), 'The game master runs the campaign and writes as the characters it voices.');
        $this->conflict(fn (): mixed => $this->mail->enrol(new Correspondent('c', 'a', 'sheet-new', 'New'), 'gm'), '"a" or the character "sheet-new" is already a correspondent.');
        $this->conflict(fn (): mixed => $this->mail->enrol(new Correspondent('c', 'e', 'sheet-b', 'Copy'), 'gm'), '"e" or the character "sheet-b" is already a correspondent.');
        $this->fails(fn (): mixed => $this->mail->enrol(new Correspondent('none', 'e', 'sheet-e', 'E'), 'gm'), CampaignNotFound::class, 'No campaign "none".');

        $this->mail->createCampaign(new Campaign('other', 'gm', 'Elsewhere'));
        $this->mail->enrol(new Correspondent('other', 'a', 'sheet-a', 'Hero a'), 'gm');
        self::assertCount(1, $this->mail->correspondents('other'));

        foreach (range(4, 50) as $index) {
            $correspondent = new Correspondent('c', 'p'.$index, 'sheet-'.$index, 'Hero');
            self::assertSame($correspondent, $this->mail->enrol($correspondent, 'gm'));
        }

        self::assertCount(50, $this->mail->correspondents('c'));
        $this->invalid(fn (): mixed => $this->mail->enrol(new Correspondent('c', 'p51', 'sheet-51', 'Hero'), 'gm'), 'A campaign has 50 correspondents at most.');
    }

    public function testAWithdrawnCorrespondentWritesNoMoreAndKeepsTheirLetters(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->mail->advanceTo('c', 13, 'gm');
        $this->denied(function (): void { $this->mail->withdraw('c', 'b', 'a'); }, 'Only the game master of "c" does this.');
        $this->conflict(function (): void { $this->mail->withdraw('c', 'nobody', 'gm'); }, '"nobody" is not a correspondent of the campaign "c".');

        $this->mail->withdraw('c', 'b', 'gm');

        self::assertSame(['a', 'd'], array_map(static fn (Correspondent $correspondent): string => $correspondent->member, $this->mail->correspondents('c')));
        self::assertSame('Dear friend', $this->mail->view('l1', 'b')->body);
        $this->denied(fn (): mixed => $this->send('l2', 'b', ['a']), '"b" is not a correspondent of the campaign "c".');
        $this->conflict(fn (): mixed => $this->send('l2', 'a', ['b']), '"b" is not a correspondent of the campaign "c".');
    }

    public function testALetterOnItsWayNeverReachesARecipientWithdrawnBeforeItArrives(): void
    {
        $this->send('arrived', 'a', ['b']);
        $this->mail->advanceTo('c', 13, 'gm');
        $this->mail->open('arrived', 'b');
        $this->send('on-its-way', 'a', ['b', 'd']);
        $this->send('held', 'a', ['b']);
        $this->mail->intercept('held', 'gm');
        $this->send('to-another', 'a', ['d']);

        $this->mail->withdraw('c', 'b', 'gm');
        $this->mail->release('held', 'gm', 14);
        $this->mail->advanceTo('c', 16, 'gm');

        self::assertSame(['arrived'], $this->ids($this->mail->inbox('c', 'b')));
        self::assertTrue($this->mail->view('arrived', 'b')->read);
        $this->notFound(fn (): mixed => $this->mail->view('on-its-way', 'b'), 'on-its-way');
        $this->notFound(fn (): mixed => $this->mail->open('held', 'b'), 'held');
        $this->notFound(fn (): mixed => $this->mail->solve('held', 'b', 'Dear friend'), 'held');
        self::assertSame(['on-its-way', 'to-another'], $this->ids($this->mail->inbox('c', 'd')));
        self::assertSame([['b'], 2], [$this->mail->letter('on-its-way')->withdrawnRecipients, $this->mail->letter('on-its-way')->revision]);
        self::assertSame([[], 2], [$this->mail->letter('arrived')->withdrawnRecipients, $this->mail->letter('arrived')->revision]);
        self::assertSame([[], 1], [$this->mail->letter('to-another')->withdrawnRecipients, $this->mail->letter('to-another')->revision]);

        $this->mail->enrol(new Correspondent('c', 'b', 'sheet-b', 'Hero b'), 'gm');
        self::assertSame(['arrived'], $this->ids($this->mail->inbox('c', 'b')));
        $this->denied(fn (): mixed => $this->send('reply', 'b', ['a'], inReplyTo: 'on-its-way'), '"b" answers only a letter they received.');
        self::assertSame('arrived', $this->send('reply', 'b', ['a'], inReplyTo: 'arrived')->inReplyTo);
    }

    public function testACorrespondentEnrolledAgainIsWithdrawnAgainWhateverBecameOfTheirLetters(): void
    {
        $this->send('lost-before', 'a', ['b']);
        $this->mail->lose('lost-before', 'gm');
        $this->send('on-its-way', 'a', ['b', 'd']);
        $this->send('held', 'a', ['b']);
        $this->mail->intercept('held', 'gm');
        $this->send('lost-after', 'a', ['b']);
        $this->mail->withdraw('c', 'b', 'gm');
        $this->mail->lose('lost-after', 'gm');
        $this->mail->enrol(new Correspondent('c', 'b', 'sheet-b', 'Hero b'), 'gm');
        $this->send('second-stay', 'a', ['b']);

        $this->mail->withdraw('c', 'b', 'gm');

        self::assertSame(['a', 'd'], array_map(static fn (Correspondent $correspondent): string => $correspondent->member, $this->mail->correspondents('c')));

        foreach (['lost-before' => 3, 'on-its-way' => 2, 'held' => 3, 'lost-after' => 3, 'second-stay' => 2] as $id => $revision) {
            self::assertSame([['b'], $revision], [$this->mail->letter($id)->withdrawnRecipients, $this->mail->letter($id)->revision], $id);
        }

        $this->mail->enrol(new Correspondent('c', 'b', 'sheet-b', 'Hero b'), 'gm');
        $this->mail->release('held', 'gm', 14);
        $this->mail->advanceTo('c', 20, 'gm');
        self::assertSame([], $this->ids($this->mail->inbox('c', 'b')));
    }

    public function testARefusalNeverTellsWhetherALetterExists(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->mail->createCampaign(new Campaign('other', 'gm2', 'Elsewhere'));
        $this->mail->enrol(new Correspondent('other', 'd', 'sheet-d', 'Dee'), 'gm2');

        foreach (['l1', 'none'] as $letter) {
            $this->notFound(fn (): mixed => $this->mail->view($letter, 'd'), $letter);
            $this->notFound(fn (): mixed => $this->mail->open($letter, 'd'), $letter);
            $this->notFound(fn (): mixed => $this->mail->solve($letter, 'd', 'x'), $letter);
            $this->denied(fn (): mixed => $this->send('r1', 'd', ['a'], inReplyTo: $letter), '"d" answers only a letter they received.');
            $this->denied(fn (): mixed => $this->mail->send('r1', 'other', 'gm2', 'S', 'B', $this->at(), true, ['d'], npc: 'X', inReplyTo: $letter), '"gm2" answers only a letter they received.');

            foreach (['a', 'gm2'] as $member) {
                $this->notFound(fn (): mixed => $this->mail->intercept($letter, $member), $letter);
                $this->notFound(fn (): mixed => $this->mail->reschedule($letter, $member, 12), $letter);
                $this->notFound(fn (): mixed => $this->mail->release($letter, $member, 12), $letter);
                $this->notFound(fn (): mixed => $this->mail->lose($letter, $member), $letter);
            }
        }

        self::assertSame(1, $this->mail->letter('l1')->revision);
    }

    public function testALetterTakesTheDaysOfTheCampaignToArrive(): void
    {
        $at = new DateTimeImmutable('2026-12-10 20:00 UTC');
        $letter = $this->mail->send('l1', 'c', 'a', 'News', "Dear friend,\nthe pass is closed.", $at, true, ['b', 'd'], ['The duke'], false);

        self::assertEquals(new Letter('l1', 'c', 'a', 'sheet-a', 'Hero a', ['b', 'd'], ['The duke'], 'News', "Dear friend,\nthe pass is closed.", $at, 10, 13, 13, false, revision: 1), $letter);
        self::assertEquals($letter, $this->mail->letter('l1'));
        self::assertSame([], $this->mail->inbox('c', 'b'));
        $this->notFound(fn (): mixed => $this->mail->view('l1', 'b'), 'l1');

        $this->mail->advanceTo('c', 12, 'gm');
        self::assertSame([], $this->mail->inbox('c', 'b'));
        $this->mail->advanceTo('c', 13, 'gm');

        self::assertSame(['l1'], $this->ids($this->mail->inbox('c', 'b')));
        self::assertSame(['l1'], $this->ids($this->mail->inbox('c', 'd')));
        self::assertSame([], $this->mail->inbox('c', 'a'));
        $this->fails(fn (): mixed => $this->mail->inbox('none', 'b'), CampaignNotFound::class, 'No campaign "none".');
        $this->fails(fn (): mixed => $this->mail->letter('none'), LetterNotFound::class, 'No letter "none".');
    }

    public function testADeliveryOfNoDaysArrivesOnTheDayItIsWritten(): void
    {
        $this->mail->createCampaign(new Campaign('fast', 'gm', 'Fast', 5, 0));
        $this->mail->enrol(new Correspondent('fast', 'a', 'sheet-a', 'Ana'), 'gm');
        $this->mail->enrol(new Correspondent('fast', 'b', 'sheet-b', 'Ben'), 'gm');
        $this->mail->send('quick', 'fast', 'a', 'Now', 'At once.', $this->at(), true, ['b']);

        self::assertSame(['quick'], $this->ids($this->mail->inbox('fast', 'b')));
        self::assertSame([], $this->mail->inbox('c', 'b'));
    }

    public function testTheInboxListsTheLettersInTheOrderTheyArrived(): void
    {
        $this->send('first', 'a', ['b']);
        $this->send('second', 'd', ['b']);
        $this->mail->reschedule('first', 'gm', 15);
        $this->mail->advanceTo('c', 20, 'gm');
        $this->send('third', 'a', ['b']);
        $this->mail->reschedule('third', 'gm', 20);

        self::assertSame(['second', 'first', 'third'], $this->ids($this->mail->inbox('c', 'b')));
        self::assertSame(['second'], $this->ids($this->mail->outbox('c', 'd')));
    }

    public function testTheLettersOnTheirWayAreListedFromZero(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->send('l2', 'a', ['d']);
        $this->mail->reschedule('l2', 'gm', 30);
        $this->mail->advanceTo('c', 13, 'gm');

        self::assertSame(['l2'], array_map(static fn (Letter $letter): string => $letter->id, $this->mail->inTransit('c', 'gm')));
    }

    public function testTheWriterIsToldTheGameMasterReadsEveryLetter(): void
    {
        $this->denied(fn (): mixed => $this->mail->send('l1', 'c', 'a', 'S', 'B', $this->at(), false, ['b']), 'A writer is told, before sending, that the game master reads every letter.');
        $this->fails(fn (): mixed => $this->mail->send('l1', 'none', 'a', 'S', 'B', $this->at(), false, ['b']), CampaignNotFound::class, 'No campaign "none".');
        self::assertNull($this->store->letter('l1'));
    }

    public function testACorrespondentWritesToCorrespondentsAndToTheCharactersOfTheGameMaster(): void
    {
        $toNpc = $this->mail->send('l1', 'c', 'a', 'Plea', 'My lord.', $this->at(), true, toNpcs: ['The duke']);

        self::assertSame([[], ['The duke'], true], [$toNpc->recipients, $toNpc->npcRecipients, $toNpc->sealed]);
        $this->denied(fn (): mixed => $this->send('l2', 'stranger', ['a']), '"stranger" is not a correspondent of the campaign "c".');
        $this->invalid(fn (): mixed => $this->mail->send('l2', 'c', 'a', 'S', 'B', $this->at(), true, ['b'], npc: 'The duke'), 'Only the game master signs as another character.');
        $this->conflict(fn (): mixed => $this->send('l2', 'a', ['b', 'gm']), '"gm" is not a correspondent of the campaign "c".');
        $this->invalid(fn (): mixed => $this->send('l2', 'a', ['a']), 'A letter goes to someone other than its writer.');
        $this->invalid(fn (): mixed => $this->send('l2', 'a', []), 'The recipients of a letter is between 1 and 20.');
        $this->conflict(fn (): mixed => $this->send('l1', 'b', ['a']), 'A letter "l1" already exists.');
        self::assertNull($this->store->letter('l2'));
    }

    public function testTheGameMasterSignsAsTheCharacterItVoices(): void
    {
        $letter = $this->mail->send('l1', 'c', 'gm', 'Summons', 'Come.', $this->at(), true, ['a'], npc: 'The duke');

        self::assertSame([null, 'The duke'], [$letter->character, $letter->signature]);
        $this->mail->reschedule('l1', 'gm', 11);
        self::assertSame([11, false], [$this->mail->view('l1', 'gm')->arrivesOn, $this->mail->view('l1', 'gm')->read]);
        $this->invalid(fn (): mixed => $this->send('l2', 'gm', ['a']), 'The game master signs a letter with the name of the character it voices.');
        $this->invalid(fn (): mixed => $this->mail->send('l2', 'c', 'gm', 'S', 'B', $this->at(), true, toNpcs: ['The king'], npc: 'The duke'), 'A letter of the game master goes to a correspondent.');
        $this->mail->advanceTo('c', 13, 'gm');
        self::assertSame('The duke', $this->mail->open('l1', 'a')->signature);
    }

    public function testACampaignHoldsTenThousandLettersAtMost(): void
    {
        foreach (range(1, InCharacterMail::MAX_LETTERS) as $index) {
            $this->store->saveLetter(new Letter('x'.$index, 'c', 'a', 'sheet-a', 'Hero a', ['b'], [], 'S', 'B', $this->at(), 10, 13, 13, revision: 1));
        }

        $this->invalid(fn (): mixed => $this->send('l1', 'a', ['b']), 'A campaign holds 10000 letters at most.');
        $this->mail->createCampaign(new Campaign('other', 'gm', 'Elsewhere'));
        $this->mail->enrol(new Correspondent('other', 'a', 'sheet-a', 'Ana'), 'gm');
        $this->mail->enrol(new Correspondent('other', 'b', 'sheet-b', 'Ben'), 'gm');
        self::assertSame('other', $this->mail->send('l1', 'other', 'a', 'S', 'B', $this->at(), true, ['b'])->campaign);
    }

    public function testAnAnswerIsToALetterTheWriterReceived(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->denied(fn (): mixed => $this->send('r1', 'b', ['a'], inReplyTo: 'l1'), '"b" answers only a letter they received.');
        $this->mail->advanceTo('c', 13, 'gm');
        $this->denied(fn (): mixed => $this->send('r1', 'd', ['a'], inReplyTo: 'l1'), '"d" answers only a letter they received.');
        $this->denied(fn (): mixed => $this->send('r1', 'b', ['a'], inReplyTo: 'none'), '"b" answers only a letter they received.');

        self::assertSame('l1', $this->send('r1', 'b', ['a'], inReplyTo: 'l1')->inReplyTo);
        self::assertSame('l1', $this->mail->send('r2', 'c', 'gm', 'S', 'B', $this->at(), true, ['a'], npc: 'The duke', inReplyTo: 'l1')->inReplyTo);

        $this->mail->createCampaign(new Campaign('other', 'gm', 'Elsewhere', 20));
        $this->mail->enrol(new Correspondent('other', 'b', 'sheet-b', 'Ben'), 'gm');
        $this->mail->enrol(new Correspondent('other', 'a', 'sheet-a', 'Ana'), 'gm');
        $this->denied(fn (): mixed => $this->mail->send('r3', 'other', 'b', 'S', 'B', $this->at(), true, ['a'], inReplyTo: 'l1'), '"b" answers only a letter they received.');
        $this->denied(fn (): mixed => $this->mail->send('r3', 'other', 'gm', 'S', 'B', $this->at(), true, ['a'], npc: 'X', inReplyTo: 'l1'), '"gm" answers only a letter they received.');
    }

    public function testEachMemberReadsTheLetterAsTheirRoleAllows(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->mail->reschedule('l1', 'gm', 11);

        $writer = $this->mail->view('l1', 'a');
        self::assertEquals(new LetterView('l1', 'c', 'Hero a', 'sheet-a', ['b'], [], 'Letter', 'Dear friend', null, false, true, false, 10, 13, null, true), $writer);
        self::assertSame([11, false], [$this->mail->view('l1', 'gm')->arrivesOn, $this->mail->view('l1', 'gm')->read]);
        self::assertEquals([$writer], $this->mail->outbox('c', 'a'));
        self::assertSame([], $this->mail->outbox('c', 'b'));
        $this->fails(fn (): mixed => $this->mail->outbox('none', 'a'), CampaignNotFound::class, 'No campaign "none".');
        $this->notFound(fn (): mixed => $this->mail->view('l1', 'd'), 'l1');
        $this->fails(fn (): mixed => $this->mail->view('none', 'a'), LetterNotFound::class, 'No letter "none".');

        $this->mail->advanceTo('c', 11, 'gm');
        self::assertSame([11, false], [$this->mail->view('l1', 'b')->arrivesOn, $this->mail->view('l1', 'b')->read]);
    }

    public function testOpeningALetterMarksItReadForItsRecipient(): void
    {
        $this->send('l1', 'a', ['b', 'd']);
        $this->mail->advanceTo('c', 13, 'gm');

        self::assertTrue($this->mail->open('l1', 'b')->read);
        self::assertTrue($this->mail->open('l1', 'b')->read);
        self::assertTrue($this->mail->open('l1', 'a')->read);
        self::assertFalse($this->mail->open('l1', 'gm')->read);
        self::assertFalse($this->mail->view('l1', 'd')->read);
        self::assertSame([['b'], 2], [$this->mail->letter('l1')->readBy, $this->mail->letter('l1')->revision]);
        $this->notFound(fn (): mixed => $this->mail->open('l1', 'stranger'), 'l1');
        $this->fails(fn (): mixed => $this->mail->open('none', 'b'), LetterNotFound::class, 'No letter "none".');
    }

    public function testALetterInCipherIsReadOnceSolved(): void
    {
        $letter = $this->send('l1', 'a', ['b', 'd'], cipher: 'caesar', key: 'key');

        self::assertSame(['caesar', 'key', 'Qrne sevraq~~~'], [$letter->cipher, $letter->cipherKey, $letter->cipherText]);
        $this->mail->advanceTo('c', 13, 'gm');

        $hidden = $this->mail->view('l1', 'b');
        self::assertSame(['Qrne sevraq~~~', 'caesar', true], [$hidden->body, $hidden->cipher, $hidden->enciphered]);
        self::assertSame(['Dear friend', false], [$this->mail->view('l1', 'a')->body, $this->mail->view('l1', 'gm')->enciphered]);

        self::assertFalse($this->mail->solve('l1', 'b', 'Dear foe'));
        self::assertSame(1, $this->mail->letter('l1')->revision);
        self::assertTrue($this->mail->solve('l1', 'b', "  DEAR-friend!\n"));
        self::assertSame(['Dear friend', false], [$this->mail->view('l1', 'b')->body, $this->mail->view('l1', 'b')->enciphered]);
        self::assertTrue($this->mail->solve('l1', 'b', 'dear friend'));
        self::assertTrue($this->mail->solve('l1', 'a', 'dear friend'));
        self::assertTrue($this->mail->solve('l1', 'gm', 'dear friend'));
        self::assertSame([['b'], 2], [$this->mail->letter('l1')->solvedBy, $this->mail->letter('l1')->revision]);
        self::assertTrue($this->mail->view('l1', 'd')->enciphered);

        $this->mail->send('accents', 'c', 'a', 'S', 'Écrit à Ørsted', $this->at(), true, ['b'], cipher: 'caesar', cipherKey: 'k');
        $this->mail->advanceTo('c', 16, 'gm');
        self::assertTrue($this->mail->solve('accents', 'b', 'écrit à ørsted'));

        $this->notFound(fn (): mixed => $this->mail->solve('l1', 'stranger', 'x'), 'l1');
        $this->invalid(fn (): mixed => $this->mail->solve('l1', 'd', ' '), 'An attempt at a cipher is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->send('plain', 'a', ['b']);
        $this->conflict(fn (): mixed => $this->mail->solve('plain', 'a', 'x'), 'The letter "plain" is not in cipher.');
        $this->fails(fn (): mixed => $this->mail->solve('none', 'b', 'x'), LetterNotFound::class, 'No letter "none".');
    }

    public function testACipherIsNamedWithItsKey(): void
    {
        $this->invalid(fn (): mixed => $this->send('l1', 'a', ['b'], cipher: 'caesar'), 'A letter in cipher names its cipher and its key.');
        $this->invalid(fn (): mixed => $this->send('l1', 'a', ['b'], key: 'key'), 'A letter in cipher names its cipher and its key.');
        $this->invalid(fn (): mixed => $this->send('l1', 'a', ['b'], cipher: 'vigenere', key: 'key'), 'No cipher "vigenere".');
        $this->invalid(static fn (): mixed => new InCharacterMail(new InMemoryMailStore(), [new ShiftCipher(), new ShiftCipher()]), 'Two ciphers are named "caesar".');
        $this->invalid(static fn (): mixed => new InCharacterMail(new InMemoryMailStore(), [new ShiftCipher('1st')]), 'The identifier of a cipher is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        $two = new InCharacterMail($this->store, [new ShiftCipher('one'), new ShiftCipher('two')]);
        self::assertSame('two', $two->send('l1', 'c', 'a', 'S', 'Hi', $this->at(), true, ['b'], cipher: 'two', cipherKey: 'k')->cipher);
        self::assertNull($this->store->letter('none'));
    }

    public function testTheGameMasterInterceptsALetterOnItsWay(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->notFound(fn (): mixed => $this->mail->intercept('l1', 'a'), 'l1');
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm', 'a'), '"a" writes or receives the letter "l1": another character intercepts it.');
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm', 'b'), '"b" writes or receives the letter "l1": another character intercepts it.');
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm', 'stranger'), '"stranger" is not a correspondent of the campaign "c".');
        $this->fails(fn (): mixed => $this->mail->intercept('none', 'gm'), LetterNotFound::class, 'No letter "none".');

        $this->mail->advanceTo('c', 11, 'gm');
        $held = $this->mail->intercept('l1', 'gm', 'd');

        self::assertSame(LetterStatus::Intercepted, $held->status);
        self::assertEquals(new Interception('d', true, 11), $held->interception);
        self::assertSame([], $this->mail->inTransit('c', 'gm'));
        self::assertEquals([$held], $this->mail->letters('c', 'gm'));
        self::assertSame(['Dear friend', true, true], [$this->mail->view('l1', 'd')->body, $this->mail->view('l1', 'd')->sealBroken, $this->mail->view('l1', 'd')->read]);
        self::assertSame([13, false], [$this->mail->view('l1', 'a')->arrivesOn, $this->mail->view('l1', 'a')->sealBroken]);
        self::assertTrue($this->mail->view('l1', 'gm')->sealBroken);
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm'), 'The letter "l1" is no longer on its way.');

        $this->mail->advanceTo('c', 13, 'gm');
        self::assertSame([], $this->mail->inbox('c', 'b'));
        $this->denied(fn (): mixed => $this->mail->letters('c', 'a'), 'Only the game master of "c" does this.');
        $this->denied(fn (): mixed => $this->mail->inTransit('c', 'a'), 'Only the game master of "c" does this.');
    }

    public function testALetterInterceptedUnopenedKeepsItsSealAndItsSecret(): void
    {
        $this->send('l1', 'a', ['b'], cipher: 'caesar', key: 'k');
        $this->mail->intercept('l1', 'gm', 'd', false);
        $this->notFound(fn (): mixed => $this->mail->view('l1', 'd'), 'l1');

        $this->mail->release('l1', 'gm', 10);
        self::assertFalse($this->mail->view('l1', 'b')->sealBroken);
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm'), 'The letter "l1" is no longer on its way.');
    }

    public function testAnInterceptorWhoOpensALetterInCipherSolvesItToReadIt(): void
    {
        $this->send('l1', 'a', ['b'], cipher: 'caesar', key: 'k');
        $this->mail->intercept('l1', 'gm', 'd');

        self::assertTrue($this->mail->view('l1', 'd')->enciphered);
        self::assertTrue($this->mail->solve('l1', 'd', 'Dear friend'));
        self::assertSame('Dear friend', $this->mail->view('l1', 'd')->body);
        self::assertSame(['d'], $this->mail->letter('l1')->solvedBy);
    }

    public function testAHeldLetterIsReleasedOrLost(): void
    {
        $this->send('l1', 'a', ['b'], sealed: false);
        $this->conflict(fn (): mixed => $this->mail->release('l1', 'gm', 12), 'The letter "l1" is not held.');
        $this->mail->intercept('l1', 'gm');
        self::assertEquals(new Interception(null, true, 10), $this->mail->letter('l1')->interception);

        $this->notFound(fn (): mixed => $this->mail->release('l1', 'a', 12), 'l1');
        $this->invalid(fn (): mixed => $this->mail->release('l1', 'gm', 9), 'The day a letter arrives is between 10 and 375.');
        $this->invalid(fn (): mixed => $this->mail->release('l1', 'gm', 376), 'The day a letter arrives is between 10 and 375.');
        $this->fails(fn (): mixed => $this->mail->release('none', 'gm', 12), LetterNotFound::class, 'No letter "none".');

        $released = $this->mail->release('l1', 'gm', 375);
        self::assertSame([LetterStatus::Posted, 375, 13], [$released->status, $released->arrivesOn, $released->expectedOn]);
        $this->mail->advanceTo('c', 375, 'gm');
        self::assertFalse($this->mail->view('l1', 'b')->sealBroken);
        $this->conflict(fn (): mixed => $this->mail->intercept('l1', 'gm'), 'The letter "l1" is no longer on its way.');

        $this->send('l2', 'a', ['b']);
        $this->mail->intercept('l2', 'gm');
        self::assertSame(LetterStatus::Lost, $this->mail->lose('l2', 'gm')->status);
        $this->mail->advanceTo('c', 400, 'gm');
        self::assertSame(['l1'], $this->ids($this->mail->inbox('c', 'b')));
        self::assertSame(['l1', 'l2'], $this->ids($this->mail->outbox('c', 'a')));
    }

    public function testALetterOnItsWayIsDelayedHastenedOrLost(): void
    {
        $this->send('l1', 'a', ['b']);
        $this->send('l2', 'a', ['d']);
        $this->mail->reschedule('l1', 'gm', 30);
        self::assertSame(['l1', 'l2'], array_map(static fn (Letter $letter): string => $letter->id, $this->mail->inTransit('c', 'gm')));

        $this->mail->advanceTo('c', 13, 'gm');
        self::assertSame(['l1'], array_map(static fn (Letter $letter): string => $letter->id, $this->mail->inTransit('c', 'gm')));
        $this->conflict(fn (): mixed => $this->mail->reschedule('l2', 'gm', 20), 'The letter "l2" is no longer on its way.');
        $this->conflict(fn (): mixed => $this->mail->lose('l2', 'gm'), 'The letter "l2" has arrived or is lost already.');
        $this->notFound(fn (): mixed => $this->mail->reschedule('l1', 'a', 20), 'l1');
        $this->notFound(fn (): mixed => $this->mail->lose('l1', 'a'), 'l1');
        $this->fails(fn (): mixed => $this->mail->lose('none', 'gm'), LetterNotFound::class, 'No letter "none".');

        self::assertSame(13, $this->mail->reschedule('l1', 'gm', 13)->arrivesOn);
        self::assertSame(['l1'], $this->ids($this->mail->inbox('c', 'b')));
        self::assertSame(['l2'], $this->ids($this->mail->inbox('c', 'd')));

        $this->send('l3', 'a', ['b']);
        $lost = $this->mail->lose('l3', 'gm');
        self::assertSame([LetterStatus::Lost, 16], [$lost->status, $this->mail->view('l3', 'a')->arrivesOn]);
        $this->conflict(fn (): mixed => $this->mail->lose('l3', 'gm'), 'The letter "l3" has arrived or is lost already.');
        $this->mail->advanceTo('c', 16, 'gm');
        $this->notFound(fn (): mixed => $this->mail->view('l3', 'b'), 'l3');
    }

    public function testALetterChangedByAnotherWriterIsRefused(): void
    {
        $letter = $this->send('l1', 'a', ['b']);
        $this->store->saveLetter($letter->lost());

        $this->conflict(function () use ($letter): void { $this->store->saveLetter($letter->sentOn(20)); }, 'The letter "l1" has changed since it was read: reload it and try again.');
        $this->conflict(function () use ($letter): void { $this->store->saveLetter($letter); }, 'The letter "l1" has changed since it was read: reload it and try again.');
    }

    /**
     * @param list<string> $to
     */
    private function send(string $id, string $author, array $to, ?string $inReplyTo = null, ?string $cipher = null, ?string $key = null, bool $sealed = true): Letter
    {
        return $this->mail->send($id, 'c', $author, 'Letter', 'Dear friend', $this->at(), true, $to, sealed: $sealed, inReplyTo: $inReplyTo, cipher: $cipher, cipherKey: $key);
    }

    private function at(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-10 20:00 UTC');
    }

    /**
     * @param list<LetterView> $views
     *
     * @return list<string>
     */
    private function ids(array $views): array
    {
        return array_map(static fn (LetterView $view): string => $view->id, $views);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function conflict(Closure $action, string $message): void
    {
        $this->fails($action, MailConflict::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function denied(Closure $action, string $message): void
    {
        $this->fails($action, NotAllowed::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function notFound(Closure $action, string $letter): void
    {
        $this->fails($action, LetterNotFound::class, \sprintf('No letter "%s".', $letter));
    }

    /**
     * @param Closure(): mixed $action
     */
    private function invalid(Closure $action, string $message): void
    {
        $this->fails($action, InvalidMail::class, $message);
    }

    /**
     * @param Closure(): mixed        $action
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $action, string $class, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail(\sprintf('Expected %s: %s', $class, $message));
    }
}
