<?php

declare(strict_types=1);

/*
 * The fuzz target of the mail of a campaign, run by `phil-dev fuzz`. The first byte sets how many days a letter takes;
 * each group of three bytes after it sends, opens, solves, intercepts, releases, reschedules or loses a letter,
 * withdraws or enrols again a correspondent, or moves the day on. Any input gives results or the library's own
 * exception, never another error, and the mail keeps its promises: the day never goes back, a recipient reads only a
 * letter that reached them, never one held or lost nor one still on its way when they were withdrawn, a text in cipher
 * until they solve it, and a writer never learns that their letter was held or lost.
 */
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Contract\GameCipherInterface;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\Exception\MailExceptionInterface;
use Tilttek\InCharacterMail\InCharacterMail;
use Tilttek\InCharacterMail\LetterStatus;
use Tilttek\InCharacterMail\LetterView;
use Tilttek\InCharacterMail\Store\InMemoryMailStore;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $store = new InMemoryMailStore();
    $cipher = new class implements GameCipherInterface {
        public function name(): string
        {
            return 'rot';
        }

        public function encipher(string $plainText, string $key): string
        {
            return str_rot13($plainText).'#'.$key;
        }
    };
    $mail = new InCharacterMail($store, [$cipher]);
    $mail->createCampaign(new Campaign('c', 'gm', 'Campaign', 0, ord($input[0]) % 5));

    foreach (['p0', 'p1', 'p2', 'p3'] as $member) {
        $mail->enrol(new Correspondent('c', $member, 'sheet-'.$member, 'Hero'), 'gm');
    }

    $members = ['gm', 'p0', 'p1', 'p2', 'p3'];
    $bodies = ['Meet at dawn.', "Two\nlines", 'Ünïcode ✉', '   ', str_repeat('x', 30)];
    $at = new DateTimeImmutable('2026-12-10 UTC');
    $sent = 0;
    /** @var array<string, array<string, true>> $notReached by letter, the recipients withdrawn before it reached them */
    $notReached = [];

    foreach (str_split(substr($input, 1), 3) as $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $member = $members[$b % 5];
        $letter = 'l'.($c % max(1, $sent + 1));
        $today = $store->campaign('c')?->today ?? 0;

        try {
            $enrolled = in_array($member, array_map(static fn (Correspondent $correspondent): string => $correspondent->member, $mail->correspondents('c')), true);

            if (7 === $a % 9 && $enrolled) {
                foreach ($store->letters('c') as $kept) {
                    if (in_array($member, $kept->recipients, true) && (LetterStatus::Posted !== $kept->status || $kept->arrivesOn > $today)) {
                        $notReached[$kept->id][$member] = true;
                    }
                }
            }

            // The seeds written before this action keep their meaning: none holds this byte.
            255 === $a ? $mail->leaveUnanswered($letter, $member) : match ($a % 9) {
                0, 1 => $mail->send('l'.$sent++, 'c', $member, 'Subject', $bodies[$c % 5], $at, 0 !== $c % 7, [$members[1 + $c % 4]], 0 === $b % 3 ? ['The duke'] : [], 0 === $c % 2, 'gm' === $member ? 'The duke' : null, 0 === $b % 4 ? 'l0' : null, 0 === $a % 3 ? 'rot' : null, 0 === $a % 3 ? 'k' : null),
                2 => $mail->open($letter, $member),
                3 => $mail->solve($letter, $member, 0 === $b % 2 ? 'meet at DAWN' : 'wrong'),
                4 => $mail->intercept($letter, 'gm', 0 === $c % 2 ? null : $members[1 + $b % 4], 0 === $b % 2),
                5 => 0 === $b % 2 ? $mail->release($letter, 'gm', $today + $c % 6) : $mail->reschedule($letter, 'gm', $today + $c % 6),
                6 => $mail->lose($letter, 'gm'),
                7 => $enrolled
                    ? $mail->withdraw('c', $member, 'gm')
                    : $mail->enrol(new Correspondent('c', $member, 'sheet-'.$member, 'Hero'), 'gm'),
                default => $mail->advanceTo('c', $today + $b % 4 - 1, 'gm'),
            };
        } catch (MailExceptionInterface) {
            continue;
        }

        $campaign = $store->campaign('c');

        if (!$campaign instanceof Campaign || $campaign->today < $today) {
            throw new LogicException('The day of the campaign went back.');
        }

        foreach ($mail->awaitingAnswer('c', 'gm') as $kept) {
            if ('gm' === $kept->author || [] === $kept->npcRecipients || $kept->leftUnanswered || !$kept->isDeliveredOn($campaign->today)) {
                throw new LogicException('A letter awaits an answer that nobody owes.');
            }
        }

        foreach ($store->letters('c') as $kept) {
            foreach ($kept->recipients as $recipient) {
                $delivered = LetterStatus::Posted === $kept->status && $kept->arrivesOn <= $campaign->today && !isset($notReached[$kept->id][$recipient]);
                $inbox = array_filter($mail->inbox('c', $recipient), static fn (LetterView $view): bool => $view->id === $kept->id);

                if ($delivered !== ([] !== $inbox)) {
                    throw new LogicException('A recipient reads a letter that did not reach them, or misses one that did.');
                }

                foreach ($inbox as $view) {
                    $solved = in_array($recipient, $kept->solvedBy, true);

                    if (null !== $kept->cipherText && $view->enciphered === $solved) {
                        throw new LogicException('A recipient reads a text in cipher they did not solve, or the cipher of one they did.');
                    }
                }
            }

            if ('gm' === $kept->author) {
                continue;
            }

            $writer = $mail->view($kept->id, $kept->author);

            if ($writer->arrivesOn !== $kept->expectedOn || $writer->sealBroken || $writer->body !== $kept->body) {
                throw new LogicException('A writer learns what became of their letter.');
            }
        }
    }
});
$config->setMaxLen(600);
