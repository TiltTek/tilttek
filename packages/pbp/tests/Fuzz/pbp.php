<?php

declare(strict_types=1);

/*
 * The fuzz target of a game played by post, run by `phil-dev fuzz`. The first byte chooses whether the game takes links;
 * each group of three bytes after it posts, edits, hides, invites, uninvites, skips a turn, archives, reopens, declares
 * an absence, or seats or unseats a player, with bodies that may write rolls and links. Any input gives results or the
 * library's own exception, never another error, and the game keeps its promises: posts are numbered without gaps and
 * dated in order, a post that rolled dice is never edited, a player never reads a whisper not theirs nor a hidden post,
 * nor a scene once unseated, the scene they read counts the posts of their thread, the turn rests with a participant,
 * and a game that takes no link holds none.
 */
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Dice\DiceRoller;
use Tilttek\Pbp\Absence;
use Tilttek\Pbp\Exception\PbpExceptionInterface;
use Tilttek\Pbp\Game;
use Tilttek\Pbp\PlayByPost;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\PostKind;
use Tilttek\Pbp\Scene;
use Tilttek\Pbp\Store\InMemoryPbpStore;
use Tilttek\Pbp\TurnMode;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $linksAllowed = 0 === ord($input[0]) % 2;
    $store = new InMemoryPbpStore();
    $pbp = new PlayByPost($store, new DiceRoller(), new Randomizer(new Mt19937(ord($input[0]))));
    $start = new DateTimeImmutable('2026-12-10 UTC');
    $pbp->createGame(new Game('g', 'gm', 'Game', 1, 1, $linksAllowed));

    foreach (['p0', 'p1', 'p2', 'p3'] as $player) {
        $pbp->seat(new Player('g', $player, 'sheet-'.$player, 'Hero', $start), 'gm');
    }

    $pbp->openScene(new Scene('s0', 'g', 'Free', $start, ['p0', 'p1']), 'gm');
    $pbp->openScene(new Scene('s1', 'g', 'Ordered', $start, ['p0', 'p1', 'p2'], TurnMode::Ordered), 'gm');

    $bodies = ['Hello.', 'Hit [roll]1d20+2[/roll]', 'Bad [roll]2d[/roll]', 'See https://example.com', 'Many [roll]4d6kh3[/roll] [roll]d%[/roll]', "Two\nlines"];
    $members = ['gm', 'p0', 'p1', 'p2', 'p3'];
    $kinds = PostKind::cases();

    foreach (str_split(substr($input, 1), 3) as $index => $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $at = $start->modify('+'.($index * 30 + $c % 60 - 20).' minutes');
        $scene = 's'.($b % 2);
        $member = $members[$c % 5];
        $kind = $kinds[$b % 4];

        try {
            // The seeds written before this action keep their meaning: none holds this byte.
            255 === $a ? $pbp->summarize($scene, 0 === $b % 7 ? '' : $bodies[$c % 6], $member) : match ($a % 9) {
                0, 1 => $pbp->post($scene, $member, $kind, $bodies[$c % 6], $at, PostKind::Whisper === $kind ? [$members[($c + 1) % 5]] : [], 0 === $b % 3, 'gm' === $member && $kind->isInCharacter() ? 'Npc' : null),
                2 => $pbp->edit($scene, 1 + $b % 8, $member, $bodies[$b % 6], $at),
                3 => $pbp->hide($scene, 1 + $c % 8, 'gm'),
                4 => $pbp->invite($scene, $member, 'gm'),
                5 => $pbp->uninvite($scene, $member, 'gm'),
                6 => $pbp->skipTurn($scene, 'gm', $at),
                7 => 0 === $b % 2 ? $pbp->archive($scene, 'gm') : $pbp->reopen($scene, 'gm', $at),
                default => match ($b % 3) {
                    0 => $pbp->unseat('g', $member, 'gm'),
                    1 => $pbp->seat(new Player('g', $member, 'sheet-'.$member, 'Hero', $at), 'gm'),
                    default => $pbp->declareAbsence(new Absence('g', $member, $at, $at->modify('+'.(1 + $c % 90).' minutes')), $at),
                },
            };
        } catch (PbpExceptionInterface) {
            continue;
        }

        foreach (['s0', 's1'] as $id) {
            $kept = $store->scene($id);
            $posts = $store->posts($id);

            if (!$kept instanceof Scene || count($posts) !== $kept->posts || ([] !== $kept->participants && !isset($kept->participants[$kept->turnIndex]))) {
                throw new LogicException('A scene lost count of its posts, or its turn rests with nobody.');
            }

            if (!$linksAllowed && str_contains($kept->summary, '://')) {
                throw new LogicException('A game that takes no link summarizes a scene with one.');
            }

            $previous = null;

            foreach ($posts as $place => $post) {
                if ($post->sequence !== $place + 1 || (null !== $previous && $post->postedAt < $previous) || ([] !== $post->rolls && null !== $post->editedAt)) {
                    throw new LogicException('Posts out of order, or a post that rolled dice was edited.');
                }

                if (!$linksAllowed && 1 === preg_match('~://~', $post->body)) {
                    throw new LogicException('A game that takes no link holds one.');
                }

                $previous = $post->postedAt;
            }

            $seated = array_map(static fn (Player $player): string => $player->member, $pbp->players('g'));

            foreach ($kept->participants as $participant) {
                if (!in_array($participant, $seated, true)) {
                    if ($kept->isOpen() || [] !== array_filter($pbp->scenes('g', $participant), static fn (Scene $scene): bool => $scene->id === $id)) {
                        throw new LogicException('A player unseated takes part in an open scene, or still reads one.');
                    }

                    continue;
                }

                $thread = $pbp->thread($id, $participant);

                foreach ($thread as $post) {
                    if ($post->isHidden() || (PostKind::Whisper === $post->kind && $post->author !== $participant && !in_array($participant, $post->recipients, true))) {
                        throw new LogicException('A player reads a hidden post or a whisper not theirs.');
                    }
                }

                $read = array_values(array_filter($pbp->scenes('g', $participant), static fn (Scene $scene): bool => $scene->id === $id));

                if (1 !== count($read) || count($thread) !== $read[0]->posts || 0 !== $read[0]->revision || $kept->summary !== $read[0]->summary) {
                    throw new LogicException('The scene a player reads counts other posts than their thread, or has another summary.');
                }
            }
        }
    }
});
$config->setMaxLen(600);
