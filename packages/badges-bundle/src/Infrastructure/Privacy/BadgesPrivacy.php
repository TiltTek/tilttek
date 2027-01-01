<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Privacy;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Contribution;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;

/**
 * The badges' part of an access or erasure request. The data subject is a member, referenced under the kind the
 * configuration names (`member` by default). The export lists the member's awards, what they show — the badges, the
 * showcase, the title —, the applications they allow to read their badges and since when, the contributions of their
 * activity, those to a hidden badge included, and, when the application registers a `ClaimStore`, their claims; the erasure deletes all
 * of it, and takes their name out of the decisions they made. The other person of a claim is never named in the export.
 */
final readonly class BadgesPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_badges';

    public function __construct(
        private Badges $badges,
        private string $memberKind,
        private ?ClaimStore $claims = null,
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
        $member = $this->member($subject);
        $awards = $this->badges->awards($member);
        $profile = $this->badges->profile($member);
        $grants = $this->badges->grants($member);
        $contributions = $this->badges->contributions($member);
        $claims = $this->claims?->ofMember($member);

        if ([] === $awards && $profile->isEmpty() && [] === $grants && [] === $contributions && [] === ($claims ?? [])) {
            return [];
        }

        return [
            'awards' => array_map(static fn (Award $award): array => $award->toArray(), $awards),
            'shown' => $profile->shown,
            'featured' => $profile->featured,
            'title' => $profile->title,
            'clients' => array_keys($grants),
            'grants' => array_map(
                static fn (string $client, DateTimeImmutable $at): array => ['client' => $client, 'granted_at' => $at->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::ATOM)],
                array_keys($grants),
                $grants,
            ),
            'contributions' => array_map(static fn (Contribution $contribution): array => $contribution->toArray(), $contributions),
            ...(null === $claims ? [] : $this->claims($claims, $member)),
        ];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $member = $this->member($subject);
        $this->badges->erase($member);
        $this->claims?->eraseMember($member);

        return ErasureReport::of(self::MODULE, [
            BadgesTables::AWARDS => ErasureEffect::Deleted,
            BadgesTables::CONTRIBUTIONS => ErasureEffect::Deleted,
            BadgesTables::PROFILES => ErasureEffect::Deleted,
            BadgesTables::GRANTS => ErasureEffect::Deleted,
            ...($this->claims instanceof ClaimStore ? ['claims' => ErasureEffect::Deleted, 'claims.reviewer' => ErasureEffect::Redacted] : []),
        ]);
    }

    /**
     * @param list<Claim> $claims
     *
     * @return array<string, list<array<string, ?string>>>
     */
    private function claims(array $claims, ResourceReference $member): array
    {
        $export = ['requests' => [], 'nominations_received' => [], 'nominations_made' => [], 'decisions_made' => []];

        foreach ($claims as $claim) {
            $identity = ['id' => $claim->id, 'badge' => $claim->badge];
            $submission = [...$identity, 'text' => $claim->text];
            $state = ['submitted_at' => $claim->submittedAt->format(DateTimeInterface::ATOM), 'status' => $claim->status->value];
            $decidedAt = $claim->decidedAt?->format(DateTimeInterface::ATOM);

            if ($member->equals($claim->candidate)) {
                $answer = ['decided_at' => $decidedAt, 'answer' => $claim->answer];

                if (ClaimKind::Request === $claim->kind) {
                    $export['requests'][] = [...$submission, 'evidence' => $claim->evidence, ...$state, ...$answer];
                } else {
                    $export['nominations_received'][] = [...$submission, ...$state, ...$answer];
                }
            }

            if (true === $claim->nominator?->equals($member)) {
                $export['nominations_made'][] = [...$submission, ...$state];
            }

            if (true === $claim->reviewer?->equals($member)) {
                $export['decisions_made'][] = [...$identity, 'status' => $claim->status->value, 'decided_at' => $decidedAt];
            }
        }

        return $export;
    }

    private function member(DataSubject $subject): ResourceReference
    {
        return ResourceReference::of($this->memberKind, $subject->value);
    }
}
