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
use Tilttek\InCharacterMail\Exception\LetterNotFound;
use Tilttek\InCharacterMail\Exception\MailConflict;
use Tilttek\InCharacterMail\Exception\NotAllowed;
use Tilttek\InCharacterMail\InCharacterMail;
use Tilttek\InCharacterMail\Letter;
use Tilttek\InCharacterMail\Store\InMemoryMailStore;

#[CoversClass(InCharacterMail::class)]
#[CoversClass(Letter::class)]
final class AwaitingAnswerTest extends TestCase
{
    private InMemoryMailStore $store;

    private InCharacterMail $mail;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryMailStore();
        $this->mail = new InCharacterMail($this->store);
        $this->mail->createCampaign(new Campaign('c', 'gm', 'The long winter', 10));
        $this->mail->enrol(new Correspondent('c', 'a', 'sheet-a', 'Hero a'), 'gm');
        $this->mail->enrol(new Correspondent('c', 'b', 'sheet-b', 'Hero b'), 'gm');
    }

    public function testALetterToACharacterOfTheGameMasterAwaitsAnAnswerOnceArrived(): void
    {
        $this->send('late', 'a', [], ['The duke']);
        $this->send('soon', 'b', ['a'], ['The duke', 'The king']);
        $this->send('between', 'a', ['b']);
        $this->send('own', 'gm', ['a'], ['The king'], 'The duke');
        $this->mail->reschedule('soon', 'gm', 11);
        $this->send('lost', 'a', [], ['The duke']);
        $this->mail->lose('lost', 'gm');

        self::assertSame([], $this->awaiting());
        $this->mail->advanceTo('c', 12, 'gm');
        self::assertSame(['soon'], $this->awaiting());
        $this->mail->advanceTo('c', 13, 'gm');
        self::assertSame(['soon', 'late'], $this->awaiting());
    }

    public function testAnAnswerToTheWriterEndsTheWait(): void
    {
        $this->send('l1', 'a', ['b'], ['The duke']);
        $this->send('l2', 'b', [], ['The duke']);
        $this->mail->advanceTo('c', 13, 'gm');

        $this->send('unrelated', 'gm', ['a'], npc: 'The duke');
        $this->send('elsewhere', 'gm', ['b'], npc: 'The duke', inReplyTo: 'l1');
        $this->send('fellow', 'b', ['a'], inReplyTo: 'l1');
        self::assertSame(['l1', 'l2'], $this->awaiting());

        $this->send('answer', 'gm', ['b', 'a'], npc: 'The king', inReplyTo: 'l1');
        $this->send('again', 'gm', ['b'], npc: 'The king', inReplyTo: 'l1');
        self::assertSame(['l2'], $this->awaiting());
        $this->fails(fn (): Letter => $this->mail->leaveUnanswered('l1', 'gm'), MailConflict::class, 'The letter "l1" awaits no answer.');
    }

    public function testTheGameMasterFilesALetterWithoutAnAnswer(): void
    {
        $this->send('l1', 'a', [], ['The duke']);
        $this->send('l2', 'b', [], ['The duke']);
        $this->fails(fn (): Letter => $this->mail->leaveUnanswered('l1', 'gm'), MailConflict::class, 'The letter "l1" awaits no answer.');
        $this->mail->advanceTo('c', 13, 'gm');
        $before = $this->mail->view('l1', 'a');

        $left = $this->mail->leaveUnanswered('l1', 'gm');

        self::assertSame([true, 2], [$left->leftUnanswered, $left->revision]);
        self::assertSame($left, $this->store->letter('l1'));
        self::assertFalse($this->mail->letter('l2')->leftUnanswered);
        self::assertSame(['l2'], $this->awaiting());
        self::assertEquals($before, $this->mail->view('l1', 'a'));
        self::assertTrue($left->openedBy('b')->leftUnanswered);
        $this->fails(fn (): Letter => $this->mail->leaveUnanswered('l1', 'gm'), MailConflict::class, 'The letter "l1" awaits no answer.');
        self::assertSame('l1', $this->send('answer', 'gm', ['a'], npc: 'The duke', inReplyTo: 'l1')->inReplyTo);
    }

    public function testOnlyTheGameMasterSortsTheMail(): void
    {
        $this->send('l1', 'a', [], ['The duke']);
        $this->mail->advanceTo('c', 13, 'gm');

        $this->fails(fn (): array => $this->mail->awaitingAnswer('c', 'a'), NotAllowed::class, 'Only the game master of "c" does this.');
        $this->fails(fn (): array => $this->mail->awaitingAnswer('none', 'gm'), CampaignNotFound::class, 'No campaign "none".');
        $this->fails(fn (): Letter => $this->mail->leaveUnanswered('l1', 'a'), LetterNotFound::class, 'No letter "l1".');
        $this->fails(fn (): Letter => $this->mail->leaveUnanswered('l9', 'gm'), LetterNotFound::class, 'No letter "l9".');
        self::assertSame(['l1'], $this->awaiting());
    }

    /**
     * @param list<string> $to
     * @param list<string> $toNpcs
     */
    private function send(string $id, string $author, array $to, array $toNpcs = [], ?string $npc = null, ?string $inReplyTo = null): Letter
    {
        return $this->mail->send($id, 'c', $author, 'Subject', 'Dear friend', new DateTimeImmutable('2026-12-26 UTC'), true, $to, $toNpcs, npc: $npc, inReplyTo: $inReplyTo);
    }

    /**
     * @return list<string>
     */
    private function awaiting(): array
    {
        return array_map(static fn (Letter $letter): string => $letter->id, $this->mail->awaitingAnswer('c', 'gm'));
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
            self::assertSame([$class, $message], [$throwable::class, $throwable->getMessage()]);

            return;
        }

        self::fail(\sprintf('Expected %s: %s', $class, $message));
    }
}
