<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Contribution;
use Tilttek\Badges\Store\InMemoryClaimStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\BadgesBundle\Infrastructure\Privacy\BadgesPrivacy;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Kit;

#[CoversClass(BadgesPrivacy::class)]
final class BadgesPrivacyTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        if (!interface_exists(PersonalDataEraser::class)) {
            self::markTestSkipped('phil/privacy-bundle is not installed: the export and erasure of a member are an optional integration.');
        }
    }

    public function testAMemberIsExportedAndErased(): void
    {
        $badges = Kit::badges();
        $member = ResourceReference::of('user', '7');
        $privacy = new BadgesPrivacy($badges, 'user');

        self::assertSame('tilttek_badges', $privacy->module()->value);
        self::assertSame([], new BadgesPrivacy($badges, 'user')->export(DataSubject::fromString('7')));

        $badges->award($member, 'organiser', 'Ran the convention');
        $badges->entitle($member, 'organiser');
        $badges->grant($member, 'portfolio');

        $export = $privacy->export(DataSubject::fromString('7'));
        self::assertSame([
            'awards' => [['badge' => 'organiser', 'member' => 'user:7', 'number' => 1, 'awarded_at' => '2026-11-07T12:00:00+00:00', 'cause' => 'Ran the convention', 'manual' => true]],
            'shown' => ['organiser'],
            'featured' => [],
            'title' => 'organiser',
            'clients' => ['portfolio'],
            'grants' => [['client' => 'portfolio', 'granted_at' => '2026-11-07T12:00:00+00:00']],
            'contributions' => [],
        ], $export);

        $report = $privacy->erase(DataSubject::fromString('7'));
        self::assertSame('tilttek_badges', $report->module->value);
        self::assertSame([
            'tilttek_badges_award' => ErasureEffect::Deleted,
            'tilttek_badges_contribution' => ErasureEffect::Deleted,
            'tilttek_badges_profile' => ErasureEffect::Deleted,
            'tilttek_badges_grant' => ErasureEffect::Deleted,
        ], $report->effects);
        self::assertSame([], new BadgesPrivacy($badges, 'user')->export(DataSubject::fromString('7')));
    }

    public function testAMemberWhoStillShowsABadgeTheyLostIsExported(): void
    {
        $badges = Kit::badges();
        $member = ResourceReference::of('member', '9');
        $badges->award($member, 'organiser');
        $badges->show($member, 'organiser');
        $badges->revoke($member, 'organiser');

        self::assertSame(['awards' => [], 'shown' => ['organiser'], 'featured' => [], 'title' => null, 'clients' => [], 'grants' => [], 'contributions' => []], new BadgesPrivacy($badges, 'member')->export(DataSubject::fromString('9')));
    }

    public function testAMemberWhoOnlyShowsOrAllowsIsExported(): void
    {
        $badges = Kit::badges();
        $member = ResourceReference::of('member', '8');
        $privacy = new BadgesPrivacy($badges, 'member');

        $badges->grant($member, 'portfolio');
        self::assertSame(['portfolio'], $privacy->export(DataSubject::fromString('8'))['clients'] ?? null);
    }

    public function testTheDateOfAConsentIsExportedInUtc(): void
    {
        $grants = new InMemoryGrantStore();
        $grants->grant(ResourceReference::of('member', '8'), 'portfolio', new DateTimeImmutable('2026-11-05 20:00:00 America/Toronto'));

        self::assertSame([['client' => 'portfolio', 'granted_at' => '2026-11-06T01:00:00+00:00']], new BadgesPrivacy(Kit::badges(grants: $grants), 'member')->export(DataSubject::fromString('8'))['grants'] ?? null);
    }

    public function testTheProgressTowardsABadgeNotEarnedYetIsExported(): void
    {
        $progress = new InMemoryProgressStore();
        $badges = Kit::badges(progress: $progress);
        $member = ResourceReference::of('member', '4');
        $at = new DateTimeImmutable('2026-11-05 20:00:00 UTC');
        $progress->add(new Contribution('commenter', 'r', $member, 'c1', 1, $at));
        $progress->add(new Contribution('secret', 'r', $member, 'e1', 1, $at));
        $privacy = new BadgesPrivacy($badges, 'member');

        self::assertSame([
            ['badge' => 'commenter', 'path' => 'r', 'member' => 'member:4', 'activity' => 'c1', 'quantity' => 1, 'occurred_at' => '2026-11-05T20:00:00+00:00'],
            ['badge' => 'secret', 'path' => 'r', 'member' => 'member:4', 'activity' => 'e1', 'quantity' => 1, 'occurred_at' => '2026-11-05T20:00:00+00:00'],
        ], $privacy->export(DataSubject::fromString('4'))['contributions'] ?? null);

        $privacy->erase(DataSubject::fromString('4'));
        self::assertSame([], $privacy->export(DataSubject::fromString('4')));
    }

    public function testTheClaimsLeaveWithTheMemberWithoutNamingAnyoneElse(): void
    {
        $claims = new InMemoryClaimStore();
        $submitted = new DateTimeImmutable('2026-11-05 20:00:00 UTC');
        $decided = new DateTimeImmutable('2026-11-06 20:00:00 UTC');
        $member = ResourceReference::of('member', '1');
        $other = ResourceReference::of('member', '2');
        $reviewer = ResourceReference::of('member', '9');
        $claims->add(new Claim('a1', ClaimKind::Request, 'organiser', $member, 'I ran it.', $submitted, evidence: 'media:8812')->refuse($reviewer, $decided, 'Not yet.'));
        $claims->add(new Claim('n1', ClaimKind::Nomination, 'games', $other, 'A great host.', $submitted, $member));
        $claims->add(new Claim('n2', ClaimKind::Nomination, 'games', $member, 'So welcoming.', $submitted, $other)->approve($reviewer, $decided));
        $claims->add(new Claim('a2', ClaimKind::Request, 'organiser', $other, 'I helped.', $submitted)->approve($member, $decided, 'Well done.'));
        $claims->add(new Claim('a3', ClaimKind::Request, 'organiser', $other, 'I helped again.', $submitted));
        $privacy = new BadgesPrivacy(Kit::badges(), 'member', $claims);

        self::assertSame([], $privacy->export(DataSubject::fromString('7')));

        $export = $privacy->export(DataSubject::fromString('1'));
        self::assertSame([
            'awards' => [],
            'shown' => [],
            'featured' => [],
            'title' => null,
            'clients' => [],
            'grants' => [],
            'contributions' => [],
            'requests' => [['id' => 'a1', 'badge' => 'organiser', 'text' => 'I ran it.', 'evidence' => 'media:8812', 'submitted_at' => '2026-11-05T20:00:00+00:00', 'status' => 'refused', 'decided_at' => '2026-11-06T20:00:00+00:00', 'answer' => 'Not yet.']],
            'nominations_received' => [['id' => 'n2', 'badge' => 'games', 'text' => 'So welcoming.', 'submitted_at' => '2026-11-05T20:00:00+00:00', 'status' => 'approved', 'decided_at' => '2026-11-06T20:00:00+00:00', 'answer' => null]],
            'nominations_made' => [['id' => 'n1', 'badge' => 'games', 'text' => 'A great host.', 'submitted_at' => '2026-11-05T20:00:00+00:00', 'status' => 'pending']],
            'decisions_made' => [['id' => 'a2', 'badge' => 'organiser', 'status' => 'approved', 'decided_at' => '2026-11-06T20:00:00+00:00']],
        ], $export);

        $report = $privacy->erase(DataSubject::fromString('1'));
        self::assertSame(ErasureEffect::Deleted, $report->effects['claims'] ?? null);
        self::assertSame(ErasureEffect::Redacted, $report->effects['claims.reviewer'] ?? null);
        self::assertCount(6, $report->effects);
        self::assertSame([], $claims->ofMember($member));
        self::assertSame('erased:member', $claims->get('a2')?->reviewer?->toString());
        self::assertSame([], $privacy->export(DataSubject::fromString('1')));
    }
}
