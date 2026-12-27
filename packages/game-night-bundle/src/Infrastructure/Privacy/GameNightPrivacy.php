<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\NightForgetter;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;

/**
 * The part of the game nights in an access or erasure request. The export holds every night the member hosts, leads a
 * table of or is signed up for, with their own sign-up and vote, and names nobody else. The erasure is that of
 * `NightForgetter`.
 */
final readonly class GameNightPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_game_night';

    private const int BATCH = 50;

    public function __construct(
        private NightCatalog $catalog,
        private NightForgetter $forgetter,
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

        try {
            $query = NightQuery::naming($member);
        } catch (InvalidNight) {
            // The nights keep nothing under a subject of another shape.
            return [];
        }

        $nights = [];

        for ($offset = 0; [] !== $page = $this->catalog->page($query, $offset, self::BATCH); $offset += self::BATCH) {
            foreach ($page as $night) {
                $nights[$night->id] = self::night($night, $member);
            }
        }

        return [] === $nights ? [] : ['nights' => array_values($nights)];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        try {
            $this->forgetter->forget($subject->value);
        } catch (InvalidNight) {
            // The nights keep nothing under a subject of another shape.
        }

        return ErasureReport::of(self::MODULE, [
            NightRecord::TABLE => ErasureEffect::Redacted,
            TableRecord::TABLE => ErasureEffect::Redacted,
            RegistrationRecord::TABLE => ErasureEffect::Deleted,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function night(GameNight $night, string $member): array
    {
        $registration = $night->registration($member);
        $led = array_filter($night->tables, static fn (Table $table): bool => $member === $table->leader);

        return [
            'id' => $night->id,
            'starts_at' => $night->startsAt->format(DateTimeInterface::ATOM),
            'ends_at' => $night->endsAt->format(DateTimeInterface::ATOM),
            'venue' => $night->venue,
            'status' => $night->status->value,
            'hosted_by_them' => $member === $night->host,
            'tables_led' => array_values(array_map(static fn (Table $table): array => ['table' => $table->id, 'game' => $table->game], $led)),
            'sign_up' => $registration instanceof Registration ? [
                'guest' => $registration->guest,
                'status' => $registration->status->value,
                'table' => $registration->table,
                'vote' => $night->ballots[$member] ?? null,
            ] : null,
        ];
    }
}
