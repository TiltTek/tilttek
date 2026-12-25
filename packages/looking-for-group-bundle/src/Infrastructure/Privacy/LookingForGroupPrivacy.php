<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\Listings\Exception\InvalidListing;
use Phil\Listings\MemberId;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\TableSafety\SafetyTool;

/**
 * Looking for group's part of an access or erasure request of phil/privacy-bundle, the data subject being the
 * member's identifier.
 *
 * The export gives the details of the member's posts and the messages they wrote; the messages they received are
 * their applicants' own. The erasure deletes both, and with each post the messages of its applications. The listings
 * and the responses themselves belong to phil/matchmaking-bundle: a post without its details is found by no search.
 */
final readonly class LookingForGroupPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_looking_for_group';

    public function __construct(
        private PostRecords $records,
        private string $prefix = LookingForGroupTables::DEFAULT_PREFIX,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = $this->member($subject);

        if (!$member instanceof MemberId) {
            return [];
        }

        $export = [];

        foreach ($this->records->postsOf($member) as $listing => $details) {
            $export['posts'][] = ['listing' => (string) $listing] + $this->exported($details);
        }

        foreach ($this->records->applicationsOf($member) as [$entry, $message]) {
            $export['applications'][] = [
                'response' => $entry->id,
                'listing' => $entry->listing->value,
                'written_at' => $entry->writtenAt->format(DateTimeInterface::ATOM),
                'message' => $message->text,
            ];
        }

        return $export;
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $member = $this->member($subject);

        if ($member instanceof MemberId) {
            $this->records->forgetMember($member);
        }

        return ErasureReport::of(self::MODULE, [
            LookingForGroupTables::details($this->prefix) => ErasureEffect::Deleted,
            LookingForGroupTables::messages($this->prefix) => ErasureEffect::Deleted,
            LookingForGroupTables::ledger($this->prefix) => ErasureEffect::Deleted,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function exported(TableDetails $details): array
    {
        $availability = $details->availability;

        return [
            'kind' => $details->kind->value,
            'systems' => $details->systems,
            'languages' => $details->languages,
            'seats' => $details->seats->count,
            'for_beginners' => $details->forBeginners,
            'safety_tools' => array_map(static fn (SafetyTool $tool): string => $tool->value, $details->safetyTools),
            'format' => $details->format?->value,
            'template' => $details->template,
            'availability' => $availability instanceof Availability ? [
                'time_zone' => $availability->timeZone->getName(),
                'slots' => array_map(static fn (WeeklySlot $slot): array => [
                    'day' => $slot->day,
                    'start_minute' => $slot->startMinute,
                    'end_minute' => $slot->endMinute,
                ], $availability->slots),
            ] : null,
        ];
    }

    /**
     * The member a subject names, or null for an identifier no member can have.
     */
    private function member(DataSubject $subject): ?MemberId
    {
        try {
            return MemberId::of($subject->value);
        } catch (InvalidListing) {
            return null;
        }
    }
}
