<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Domain\Model\PlayRecord;
use Tilttek\PlayLogBundle\Domain\Model\RefusalRecord;
use Tilttek\PlayLogBundle\Domain\Model\SeatRecord;

/**
 * The part of the play log in an access or erasure request. The export holds every play the member logged, sits in or
 * declined, with their own seat; it counts the other players and names none, since who they are is about them, and says
 * that a group they do not play in reads a play without naming it, unless they logged the play for that group. The
 * erasure is the library's: the plays the member logged are deleted, their seats of the others become anonymous, and
 * their refusals go.
 */
final readonly class PlayLogPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_play_log';

    private const int BATCH = 200;

    /** How many times in a row a play may change under the erasure before it gives up; running it again takes over. */
    private const int CONFLICTS = 5;

    public function __construct(
        private PlayLog $log,
        private PlayCatalog $catalog,
        private PlayerAccess $access,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = $subject->value;

        if (!self::isMember($member)) {
            return [];
        }

        $queries = [PlayQuery::recordedBy($member), PlayQuery::ofMember($member), PlayQuery::pendingFor($member), PlayQuery::declinedBy($member)];
        $groups = $this->access->groups($member);
        $plays = [];

        foreach ($queries as $query) {
            for ($offset = 0; [] !== $page = $this->catalog->page($query, $offset, self::BATCH); $offset += self::BATCH) {
                foreach ($page as $play) {
                    $plays[$play->id] = self::play($play, $member, $groups);
                }
            }
        }

        return [] === $plays ? [] : ['plays' => array_values($plays)];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        // The log keeps nothing under a subject of another shape.
        if (self::isMember($subject->value)) {
            $this->forget($subject->value);
        }

        return ErasureReport::of(self::MODULE, [
            PlayRecord::TABLE => ErasureEffect::Deleted,
            SeatRecord::TABLE => ErasureEffect::Redacted,
            RefusalRecord::TABLE => ErasureEffect::Deleted,
        ]);
    }

    private function forget(string $member): void
    {
        $conflicts = 0;

        while (true) {
            try {
                if (0 === $this->log->forget($member, self::BATCH)) {
                    return;
                }

                $conflicts = 0;
            } catch (PlayConflict $conflict) {
                if (++$conflicts > self::CONFLICTS) {
                    throw $conflict;
                }
            }
        }
    }

    private static function isMember(string $subject): bool
    {
        try {
            PlayQuery::ofMember($subject);
        } catch (InvalidPlay) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, string> $groups the names of the groups the member plays in, by identifier
     *
     * @return array<string, mixed>
     */
    private static function play(Play $play, string $member, array $groups): array
    {
        $seat = $play->seat($member);
        $otherGroup = null !== $play->group && !isset($groups[$play->group]);

        return [
            'id' => $play->id,
            'game' => $play->game,
            'played_at' => $play->playedAt?->format(DateTimeInterface::ATOM),
            'minutes' => $play->minutes,
            'result' => $play->result->value,
            'group' => $otherGroup && $member !== $play->recordedBy ? null : $play->group,
            'other_group' => $otherGroup,
            'place' => $play->place,
            'logged_by_them' => $member === $play->recordedBy,
            'players' => \count($play->seats),
            'seat' => $seat instanceof Seat ? ['score' => $seat->score, 'won' => $play->won($seat), 'confirmed' => $seat->confirmed] : null,
            'declined' => $play->declinedBy($member),
        ];
    }
}
