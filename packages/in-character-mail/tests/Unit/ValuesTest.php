<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\Exception\InvalidMail;
use Tilttek\InCharacterMail\Interception;
use Tilttek\InCharacterMail\Internal\Guard;
use Tilttek\InCharacterMail\Letter;
use Tilttek\InCharacterMail\LetterStatus;
use Tilttek\InCharacterMail\LetterView;

#[CoversClass(Campaign::class)]
#[CoversClass(Correspondent::class)]
#[CoversClass(Interception::class)]
#[CoversClass(Letter::class)]
#[CoversClass(LetterStatus::class)]
#[CoversClass(LetterView::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidMail::class)]
final class ValuesTest extends TestCase
{
    private const string IDENTIFIER = ' is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.';

    public function testACampaignKeepsItsDayAndItsDelivery(): void
    {
        $campaign = new Campaign('c', 'gm', 'Winter');

        self::assertSame(['c', 'gm', 'Winter', 0, 3, 0], [$campaign->id, $campaign->gameMaster, $campaign->title, $campaign->today, $campaign->deliveryDays, $campaign->revision]);
        self::assertEquals(new Campaign('c', 'gm', 'Winter', 7, 3, 1), $campaign->savedOn(7));
        self::assertSame(2, $campaign->savedOn(1)->savedOn(2)->revision);
        self::assertSame(Campaign::MAX_DAY, new Campaign('c', 'gm', str_repeat('t', 200), Campaign::MAX_DAY, 365)->today);
        self::assertSame(-Campaign::MAX_DAY, new Campaign('c', 'gm', 't', -Campaign::MAX_DAY, 0)->today);

        $this->invalid(static fn (): Campaign => new Campaign('1c', 'gm', 't'), 'The identifier of a campaign'.self::IDENTIFIER);
        $this->invalid(static fn (): Campaign => new Campaign('c', 'g m', 't'), 'The identifier of a game master'.self::IDENTIFIER);
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', str_repeat('t', 201)), 'The title of a campaign is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', 't', Campaign::MAX_DAY + 1), 'The day of a campaign is between -100000000 and 100000000.');
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', 't', -Campaign::MAX_DAY - 1), 'The day of a campaign is between -100000000 and 100000000.');
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', 't', 0, -1), 'The days a letter takes to arrive is between 0 and 365.');
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', 't', 0, 366), 'The days a letter takes to arrive is between 0 and 365.');
        $this->invalid(static fn (): Campaign => new Campaign('c', 'gm', 't', 0, 3, -1), 'The revision of a campaign is between 0 and '.\PHP_INT_MAX.'.');
    }

    public function testACorrespondentWritesAsTheirCharacter(): void
    {
        $correspondent = new Correspondent('c', 'a', 'sheet-a', str_repeat('n', 100));

        self::assertSame(['c', 'a', 'sheet-a'], [$correspondent->campaign, $correspondent->member, $correspondent->character]);
        $this->invalid(static fn (): Correspondent => new Correspondent('', 'a', 's', 'Ana'), 'The identifier of a campaign'.self::IDENTIFIER);
        $this->invalid(static fn (): Correspondent => new Correspondent('c', '', 's', 'Ana'), 'The identifier of a member'.self::IDENTIFIER);
        $this->invalid(static fn (): Correspondent => new Correspondent('c', 'a', '', 'Ana'), 'The identifier of a character'.self::IDENTIFIER);
        $this->invalid(static fn (): Correspondent => new Correspondent('c', 'a', 's', str_repeat('n', 101)), 'The name of a character is UTF-8 text without control characters, 100 bytes at most, not blank.');
    }

    public function testAnInterceptionSaysByWhomAndWhetherItWasOpened(): void
    {
        $interception = new Interception('d', false, -Campaign::MAX_DAY);

        self::assertSame(['d', false, -Campaign::MAX_DAY], [$interception->by, $interception->opened, $interception->onDay]);
        self::assertNull(new Interception(null, true, Campaign::MAX_DAY)->by);
        $this->invalid(static fn (): Interception => new Interception('', true, 0), 'The identifier of an interceptor'.self::IDENTIFIER);
        $this->invalid(static fn (): Interception => new Interception(null, true, Campaign::MAX_DAY + 1), 'The day of an interception is between -100000000 and 100000000.');
        $this->invalid(static fn (): Interception => new Interception(null, true, -Campaign::MAX_DAY - 1), 'The day of an interception is between -100000000 and 100000000.');
    }

    public function testALetterKnowsWhereItStands(): void
    {
        $letter = $this->letter();

        self::assertSame(['l', 'c', 'a', 'sheet-a', 'Ana', ['b'], [], 'Subject', 'Body', 10, 13, 13], [$letter->id, $letter->campaign, $letter->author, $letter->character, $letter->signature, $letter->recipients, $letter->npcRecipients, $letter->subject, $letter->body, $letter->writtenOn, $letter->expectedOn, $letter->arrivesOn]);
        self::assertSame([true, null, null, null, null, LetterStatus::Posted, null, [], [], 0], [$letter->sealed, $letter->inReplyTo, $letter->cipher, $letter->cipherKey, $letter->cipherText, $letter->status, $letter->interception, $letter->readBy, $letter->solvedBy, $letter->revision]);
        self::assertSame([], $letter->withdrawnRecipients);
        self::assertTrue($letter->isRecipient('b'));
        self::assertFalse($letter->isRecipient('a'));
        self::assertFalse($letter->isDeliveredOn(12));
        self::assertTrue($letter->isDeliveredOn(13));
        self::assertTrue($letter->isInTransitOn(12));
        self::assertFalse($letter->isInTransitOn(13));
        self::assertFalse($letter->isSealBroken());
        self::assertSame(1, $letter->savedFirst()->revision);

        $held = $letter->intercepted(new Interception(null, true, 11));
        self::assertSame([LetterStatus::Intercepted, 1, true], [$held->status, $held->revision, $held->isSealBroken()]);
        self::assertFalse($held->isDeliveredOn(13));
        self::assertFalse($held->isInTransitOn(12));
        self::assertFalse($letter->intercepted(new Interception(null, false, 11))->isSealBroken());
        self::assertEquals(new Interception('x', false, 12), $held->intercepted(new Interception('x', false, 12))->interception);
        self::assertFalse($this->letter(sealed: false)->intercepted(new Interception(null, true, 11))->isSealBroken());

        $released = $held->sentOn(20);
        self::assertSame([LetterStatus::Posted, 20, 13, 2, true], [$released->status, $released->arrivesOn, $released->expectedOn, $released->revision, $released->isSealBroken()]);
        self::assertSame(LetterStatus::Lost, $released->lost()->status);
        self::assertSame([false, true, false], [$letter->reaches('b', 12), $letter->reaches('b', 13), $letter->reaches('a', 13)]);
        self::assertFalse($held->reaches('b', 13));
        $withdrawn = $letter->withdrawnFrom('b');
        self::assertSame([['b'], 1, false, true], [$withdrawn->withdrawnRecipients, $withdrawn->revision, $withdrawn->reaches('b', 13), $withdrawn->isRecipient('b')]);
        $toTwo = new Letter('l', 'c', 'a', null, 'S', ['b', 'd'], [], 'S', 'B', $this->at(), 0, 0, 0);
        self::assertSame(['d', 'b'], $toTwo->withdrawnFrom('d')->withdrawnFrom('b')->withdrawnRecipients);
        self::assertFalse($released->lost()->isDeliveredOn(30));
        self::assertSame(['b'], $letter->openedBy('b')->readBy);
        self::assertSame(['b', 'd'], $letter->solvedByMember('b')->solvedByMember('d')->solvedBy);
        self::assertSame(['posted', 'intercepted', 'lost'], array_map(static fn (LetterStatus $status): string => $status->value, LetterStatus::cases()));
    }

    public function testALetterChangedKeepsEverythingElse(): void
    {
        $letter = new Letter('l', 'c', 'gm', null, 'The duke', ['b'], ['The king'], 'S', "Line\nline", $this->at(), 10, 12, 12, false, 'earlier', 'caesar', 'key', 'Text', LetterStatus::Posted, null, ['b'], ['b'], 4, ['b']);
        $changed = $letter->openedBy('d');

        self::assertEquals(new Letter('l', 'c', 'gm', null, 'The duke', ['b'], ['The king'], 'S', "Line\nline", $this->at(), 10, 12, 12, false, 'earlier', 'caesar', 'key', 'Text', LetterStatus::Posted, null, ['b', 'd'], ['b'], 5, ['b']), $changed);
        self::assertEquals(new Interception('x', true, 11), $letter->intercepted(new Interception('x', true, 11))->sentOn(12)->interception);
    }

    /**
     * @param Closure(): Letter $build
     */
    #[DataProvider('lettersOutOfShape')]
    public function testALetterOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->invalid($build, $message);
    }

    /**
     * @return iterable<string, array{Closure(): Letter, string}>
     */
    public static function lettersOutOfShape(): iterable
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $max = Campaign::MAX_DAY + Campaign::MAX_DELIVERY_DAYS;

        yield 'identifier' => [static fn (): Letter => new Letter('', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0), 'The identifier of a letter'.self::IDENTIFIER];
        yield 'campaign' => [static fn (): Letter => new Letter('l', '', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0), 'The identifier of a campaign'.self::IDENTIFIER];
        yield 'writer' => [static fn (): Letter => new Letter('l', 'c', '', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0), 'The identifier of a writer'.self::IDENTIFIER];
        yield 'character' => [static fn (): Letter => new Letter('l', 'c', 'a', '', 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0), 'The identifier of a character'.self::IDENTIFIER];
        yield 'signature' => [static fn (): Letter => new Letter('l', 'c', 'a', null, str_repeat('s', 101), ['b'], [], 'S', 'B', $at, 0, 0, 0), 'The signature of a letter is UTF-8 text without control characters, 100 bytes at most, not blank.'];
        yield 'subject' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], "S\nS", 'B', $at, 0, 0, 0), 'The subject of a letter is UTF-8 text without control characters, 200 bytes at most, not blank.'];
        yield 'body too long' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', str_repeat('b', 20_001), $at, 0, 0, 0), 'The body of a letter is UTF-8 text without control characters, 20000 bytes at most, not blank.'];
        yield 'body with a tab' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', "B\tB", $at, 0, 0, 0), 'The body of a letter is UTF-8 text without control characters, 20000 bytes at most, not blank.'];
        yield 'body not UTF-8' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', "\xFF", $at, 0, 0, 0), 'The body of a letter is UTF-8 text without control characters, 20000 bytes at most, not blank.'];
        yield 'no recipient' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', [], [], 'S', 'B', $at, 0, 0, 0), 'The recipients of a letter is between 1 and 20.'];
        yield 'too many recipients' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', array_map(static fn (int $i): string => 'm'.$i, range(1, 10)), array_map(static fn (int $i): string => 'N'.$i, range(1, 11)), 'S', 'B', $at, 0, 0, 0), 'The recipients of a letter is between 1 and 20.'];
        yield 'recipient' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['-'], [], 'S', 'B', $at, 0, 0, 0), 'The identifier of a recipient'.self::IDENTIFIER];
        yield 'reader' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, readBy: ['-']), 'The identifier of a recipient'.self::IDENTIFIER];
        yield 'solver' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, solvedBy: ['-']), 'The identifier of a recipient'.self::IDENTIFIER];
        yield 'npc name' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', [], [' '], 'S', 'B', $at, 0, 0, 0), 'The name of a character is UTF-8 text without control characters, 100 bytes at most, not blank.'];
        yield 'recipient twice' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b', 'b'], [], 'S', 'B', $at, 0, 0, 0), 'A letter names each one once.'];
        yield 'npc twice' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', [], ['N', 'N'], 'S', 'B', $at, 0, 0, 0), 'A letter names each one once.'];
        yield 'reader twice' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, readBy: ['b', 'b']), 'The readers of a letter names each one once.'];
        yield 'solver twice' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, solvedBy: ['b', 'b']), 'The solvers of a letter names each one once.'];
        yield 'to its writer' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b', 'a'], [], 'S', 'B', $at, 0, 0, 0), 'A letter goes to someone other than its writer.'];
        yield 'written too late' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, Campaign::MAX_DAY + 1, $max, $max), 'The day a letter is written is between -100000000 and 100000000.'];
        yield 'written too early' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, -Campaign::MAX_DAY - 1, 0, 0), 'The day a letter is written is between -100000000 and 100000000.'];
        yield 'due before written' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 5, 4, 5), 'The day a letter is due is between 5 and 100000365.'];
        yield 'due too late' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 5, $max + 1, 5), 'The day a letter is due is between 5 and 100000365.'];
        yield 'arrives before written' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 5, 5, 4), 'The day a letter arrives is between 5 and 100000365.'];
        yield 'arrives too late' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 5, 5, $max + 1), 'The day a letter arrives is between 5 and 100000365.'];
        yield 'revision' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, revision: -1), 'The revision of a letter is between 0 and '.\PHP_INT_MAX.'.'];
        yield 'answered' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, inReplyTo: ''), 'The identifier of the letter answered'.self::IDENTIFIER];
        yield 'key without cipher' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipherKey: 'k'), 'A letter has a key and a text in cipher only with its cipher.'];
        yield 'text without cipher' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipherText: 't'), 'A letter has a key and a text in cipher only with its cipher.'];
        yield 'cipher' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: '', cipherKey: 'k', cipherText: 't'), 'The identifier of a cipher'.self::IDENTIFIER];
        yield 'no key' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: 'x', cipherText: 't'), 'The key of a cipher is UTF-8 text without control characters, 200 bytes at most, not blank.'];
        yield 'key too long' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: 'x', cipherKey: str_repeat('k', 201), cipherText: 't'), 'The key of a cipher is UTF-8 text without control characters, 200 bytes at most, not blank.'];
        yield 'key on lines' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: 'x', cipherKey: "k\nk", cipherText: 't'), 'The key of a cipher is UTF-8 text without control characters, 200 bytes at most, not blank.'];
        yield 'no text in cipher' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: 'x', cipherKey: 'k'), 'The text in cipher of a letter is UTF-8 text without control characters, 80000 bytes at most, not blank.'];
        yield 'text in cipher too long' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, cipher: 'x', cipherKey: 'k', cipherText: str_repeat('t', 80_001)), 'The text in cipher of a letter is UTF-8 text without control characters, 80000 bytes at most, not blank.'];
        yield 'withdrawn recipient' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, withdrawnRecipients: ['-']), 'The identifier of a recipient'.self::IDENTIFIER];
        yield 'withdrawn twice' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, withdrawnRecipients: ['b', 'b']), 'The withdrawn recipients of a letter names each one once.'];
        yield 'withdrawn not a recipient' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, withdrawnRecipients: ['d']), 'A letter withdraws only its own recipients.'];
        yield 'held without how' => [static fn (): Letter => new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $at, 0, 0, 0, status: LetterStatus::Intercepted), 'An intercepted letter says how.'];
    }

    public function testALetterAtItsBoundsIsKept(): void
    {
        $max = Campaign::MAX_DAY + Campaign::MAX_DELIVERY_DAYS;
        $letter = new Letter('l', 'c', 'a', 'sheet', str_repeat('s', 100), array_map(static fn (int $i): string => 'm'.$i, range(1, 10)), array_map(static fn (int $i): string => str_repeat('n', 99).$i, range(0, 9)), str_repeat('s', 200), "Line\n".str_repeat('b', 19_995), $this->at(), Campaign::MAX_DAY, $max, $max, cipher: 'x', cipherKey: str_repeat('k', 200), cipherText: "t\n".str_repeat('t', 79_998), status: LetterStatus::Intercepted, interception: new Interception(null, false, 0), revision: \PHP_INT_MAX);

        self::assertCount(20, [...$letter->recipients, ...$letter->npcRecipients]);
        self::assertSame(-Campaign::MAX_DAY, new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'B', $this->at(), -Campaign::MAX_DAY, -Campaign::MAX_DAY, -Campaign::MAX_DAY)->writtenOn);
        $defaults = new Letter('l', 'c', 'a', null, 'S', [], ['N'], 'S', 'B', $this->at(), 0, 0, 0);
        self::assertSame([['N'], true], [$defaults->npcRecipients, $defaults->sealed]);
        self::assertSame('Écrit à l’encre', new Letter('l', 'c', 'a', null, 'S', ['b'], [], 'S', 'Écrit à l’encre', $this->at(), 0, 0, 0)->body);
    }

    public function testTheViewOfALetterHoldsWhatItWasGiven(): void
    {
        $view = new LetterView('l', 'c', 'Ana', 'sheet-a', ['b'], ['N'], 'S', 'B', 'caesar', true, true, false, 1, 4, 'k', true);

        self::assertSame(['l', 'c', 'Ana', 'sheet-a', ['b'], ['N'], 'S', 'B', 'caesar', true, true, false, 1, 4, 'k', true], [$view->id, $view->campaign, $view->signature, $view->character, $view->recipients, $view->npcRecipients, $view->subject, $view->body, $view->cipher, $view->enciphered, $view->sealed, $view->sealBroken, $view->writtenOn, $view->arrivesOn, $view->inReplyTo, $view->read]);
    }

    public function testTheGuardAcceptsTheBoundsOfAnIdentifier(): void
    {
        self::assertSame('a'.str_repeat('9', 127), Guard::identifier('a'.str_repeat('9', 127), 'x'));
        self::assertSame('Z_.:-', Guard::identifier('Z_.:-', 'x'));
        $this->invalid(static fn (): string => Guard::identifier('a'.str_repeat('9', 128), 'x'), 'The identifier of x'.self::IDENTIFIER);
        $this->invalid(static fn (): string => Guard::identifier("a\n", 'x'), 'The identifier of x'.self::IDENTIFIER);
        $this->invalid(static fn (): string => Guard::identifier('a@b', 'x'), 'The identifier of x'.self::IDENTIFIER);
        self::assertSame(' a ', Guard::text(' a ', 3, 'x'));
        self::assertSame(5, Guard::range(5, 5, 5, 'x'));
    }

    private function letter(bool $sealed = true): Letter
    {
        return new Letter('l', 'c', 'a', 'sheet-a', 'Ana', ['b'], [], 'Subject', 'Body', $this->at(), 10, 13, 13, $sealed);
    }

    private function at(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-10 UTC');
    }

    /**
     * @param Closure(): mixed $action
     */
    private function invalid(Closure $action, string $message): void
    {
        try {
            $action();
        } catch (InvalidMail $invalidMail) {
            self::assertSame($message, $invalidMail->getMessage());

            return;
        }

        self::fail('Expected InvalidMail: '.$message);
    }
}
