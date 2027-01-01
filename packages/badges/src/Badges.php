<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Badges\Contract\Holders;
use Tilttek\Badges\Contract\Team;
use Tilttek\Badges\Exception\AccessDenied;
use Tilttek\Badges\Exception\AwardConflict;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\NotEarned;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\Badges\Store\GrantStore;
use Tilttek\Badges\Store\ProfileStore;
use Tilttek\Badges\Store\ProgressStore;

/**
 * The members' badges: what each holds and how far they are from the others, the badges awarded and withdrawn by hand,
 * what each member chooses to show — the badges, the showcase, the title —, what they share, which applications they
 * allow to read their badges, and their erasure.
 *
 * A badge a member earned is private until they show it; a hidden badge they have not earned is left out of their
 * overview, and its criterion with it. An archived badge is no longer awarded and is left out of the overview of those
 * who do not hold it; those who hold it keep it and may still show it. A draft badge exists for the members of the
 * team only, and is shown to no one.
 */
final readonly class Badges
{
    public const int DEFAULT_SHOWCASE_SIZE = 6;

    /**
     * How many times an award by hand takes the next number, when awards made at the same time take it first.
     */
    public const int AWARD_ATTEMPTS = 5;

    public function __construct(
        private Evaluator $evaluator,
        private ProgressStore $progress,
        private AwardStore $awards,
        private ProfileStore $profiles,
        private GrantStore $grants,
        private ClockInterface $clock,
        private int $showcaseSize = self::DEFAULT_SHOWCASE_SIZE,
        private ?Team $team = null,
        private ?Holders $holders = null,
    ) {
        if ($showcaseSize < 1) {
            throw InvalidBadge::because(\sprintf('A showcase holds at least one badge; %d is not a size.', $showcaseSize));
        }
    }

    public function catalog(): Catalog
    {
        return $this->evaluator->catalog();
    }

    /**
     * The member's awards, by the moment they were earned.
     *
     * @return list<Award>
     */
    public function awards(ResourceReference $member): array
    {
        return $this->awards->of($member);
    }

    /**
     * @throws UnknownBadge
     */
    public function has(ResourceReference $member, string $code): bool
    {
        return [] !== $this->awards->of($member, $this->catalog()->get($code)->code);
    }

    /**
     * @throws UnknownBadge also for a draft badge, to a member outside the team
     */
    public function progress(ResourceReference $member, string $code): Progress
    {
        return $this->evaluator->progress($this->visible($member, $code), $member);
    }

    /**
     * Where the member stands with every badge of the catalog, in its order; a hidden or archived badge they have not
     * earned is left out, and a draft badge unless they are on the team.
     *
     * @return list<Standing>
     */
    public function overview(ResourceReference $member): array
    {
        $standings = [];
        $held = array_count_values(array_map(static fn (Award $award): string => $award->badge, $this->awards->of($member)));

        foreach ($this->catalog()->all() as $badge) {
            if ($badge->draft && !$this->onTeam($member)) {
                continue;
            }

            $standing = new Standing($badge, $this->evaluator->progress($badge, $member), $held[$badge->code] ?? 0);

            if ((!$badge->hidden && !$badge->archived) || $standing->isEarned()) {
                $standings[] = $standing;
            }
        }

        return $standings;
    }

    /**
     * Awards the badge by hand — whatever its criterion —, for the reason given; a badge that is not repeatable and is
     * already held is not awarded again, and the award held is returned.
     *
     * Two awards made at the same time read the same awards and choose the same number; the store keeps one. The other
     * reads the awards again: for a badge that is not repeatable, it returns the award kept; for a repeatable badge,
     * both awards are wanted, and it takes the next number, `AWARD_ATTEMPTS` times at most.
     *
     * @throws UnknownBadge  also for a draft badge, to a member outside the team
     * @throws InvalidBadge  when the badge is archived
     * @throws LimitReached  when the badge went to its first members, and not to this one
     * @throws AwardConflict when other awards took the next number at every attempt
     */
    public function award(ResourceReference $member, string $code, ?string $reason = null): Award
    {
        $badge = $this->awardable($member, $code);

        for ($attempt = 0; $attempt < self::AWARD_ATTEMPTS; ++$attempt) {
            $held = $this->awards->of($member, $code);

            if (!$badge->repeatable && [] !== $held) {
                return $held[0];
            }

            $taken = [...$held, ...array_filter($this->awards->withdrawn($member), static fn (Award $award): bool => $award->badge === $code)];
            $award = new Award($code, $member, max([0, ...array_map(static fn (Award $award): int => $award->number, $taken)]) + 1, $this->clock->now(), $reason, true);

            if ($this->awards->add($award)) {
                return $award;
            }
        }

        throw AwardConflict::after($code, $member->toString(), self::AWARD_ATTEMPTS);
    }

    /**
     * The badge, if it may be awarded to the member now: visible to them, not archived, and — when it is kept for its
     * first members — held by fewer than its limit, or already by them.
     *
     * Two awards made at the same time may both see one place left: a limit is kept to the award or two.
     *
     * @throws UnknownBadge also for a draft badge, to a member outside the team
     * @throws InvalidBadge when the badge is archived, or limited without the holders to count
     * @throws LimitReached
     */
    public function awardable(ResourceReference $member, string $code): Badge
    {
        $badge = $this->visible($member, $code);

        if ($badge->archived) {
            throw InvalidBadge::because(\sprintf('The badge "%s" is archived: it is no longer awarded.', $code));
        }

        if (null === $badge->limit || [] !== $this->awards->of($member, $code)) {
            return $badge;
        }

        if (!$this->holders instanceof Holders) {
            throw InvalidBadge::because(\sprintf('The badge "%s" is kept for its first members: counting them takes the holders.', $code));
        }

        if ($this->holders->holding($code) >= $badge->limit) {
            throw LimitReached::badge($code, $badge->limit);
        }

        return $badge;
    }

    /**
     * Withdraws the awards of the badge made by hand; those earned by the activity stay, since the activity would
     * earn them again.
     *
     * @return int how many awards were withdrawn
     *
     * @throws UnknownBadge
     */
    public function revoke(ResourceReference $member, string $code): int
    {
        $revoked = 0;

        foreach ($this->awards->of($member, $this->catalog()->get($code)->code) as $award) {
            if ($award->manual) {
                $this->awards->remove($award);
                ++$revoked;
            }
        }

        return $revoked;
    }

    public function profile(ResourceReference $member): Profile
    {
        return $this->profiles->get($member);
    }

    /**
     * Makes an earned badge public.
     *
     * @throws UnknownBadge
     * @throws NotEarned
     */
    public function show(ResourceReference $member, string $code): void
    {
        $earned = $this->earned($member, $code);
        $this->profiles->update($member, static fn (Profile $profile): Profile => $profile->show($earned));
    }

    /**
     * Makes a badge private again, out of the showcase and off as a title.
     */
    public function hide(ResourceReference $member, string $code): void
    {
        $this->profiles->update($member, static fn (Profile $profile): Profile => $profile->hide($code));
    }

    /**
     * Replaces the showcase with these earned badges, in this order, each made public.
     *
     * @param list<string> $codes
     *
     * @throws UnknownBadge
     * @throws NotEarned
     */
    public function feature(ResourceReference $member, array $codes): void
    {
        if (\count($codes) > $this->showcaseSize) {
            throw InvalidBadge::because(\sprintf('A showcase holds at most %d badges; %d were chosen.', $this->showcaseSize, \count($codes)));
        }

        $earned = array_map(fn (string $code): string => $this->earned($member, $code), $codes);
        $this->profiles->update($member, static fn (Profile $profile): Profile => $profile->feature($earned));
    }

    /**
     * Wears an earned badge as the title beside the member's name, made public; none when null.
     *
     * @throws UnknownBadge
     * @throws NotEarned
     */
    public function entitle(ResourceReference $member, ?string $code): void
    {
        $earned = null === $code ? null : $this->earned($member, $code);
        $this->profiles->update($member, static fn (Profile $profile): Profile => $profile->entitle($earned));
    }

    /**
     * What anyone may see of the member's badges: the badges they show and still hold, their showcase and their title;
     * archived badges with them, drafts never.
     */
    public function showcase(ResourceReference $member): Showcase
    {
        $profile = $this->profiles->get($member);
        $held = array_map(static fn (Award $award): string => $award->badge, $this->awards->of($member));
        $title = $this->public(null === $profile->title ? [] : [$profile->title], $held);

        return new Showcase($title[0] ?? null, $this->public($profile->featured, $held), $this->public($profile->shown, $held));
    }

    /**
     * Shares the award of the highest number of an earned badge through the channel, at the member's request — the
     * last one earned, whatever the moment its activity says —; returns what the channel made of it.
     *
     * @throws UnknownBadge
     * @throws NotEarned
     */
    public function share(ResourceReference $member, string $code, ShareChannel $channel): string
    {
        $held = $this->awards->of($member, $this->earned($member, $code));
        usort($held, static fn (Award $a, Award $b): int => $b->number <=> $a->number);

        return $channel->share($held[0], $this->catalog()->get($code));
    }

    /**
     * Allows another application to read the member's badges, until the member withdraws it.
     */
    public function grant(ResourceReference $member, string $client): void
    {
        if (1 !== preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $client)) {
            throw InvalidBadge::because(\sprintf('"%s" is not an application name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $client));
        }

        $this->grants->grant($member, $client, $this->clock->now());
    }

    /**
     * Withdraws the consent given to an application; false when there was none.
     */
    public function withdraw(ResourceReference $member, string $client): bool
    {
        return $this->grants->withdraw($member, $client);
    }

    /**
     * The applications the member allows to read their badges.
     *
     * @return list<string>
     */
    public function clients(ResourceReference $member): array
    {
        return $this->grants->clients($member);
    }

    /**
     * The moment the member allowed each application, by its name.
     *
     * @return array<string, DateTimeImmutable>
     */
    public function grants(ResourceReference $member): array
    {
        return $this->grants->grants($member);
    }

    /**
     * The member's awards, read by another application with their consent; the draft badges are left out.
     *
     * @return list<Award>
     *
     * @throws AccessDenied
     */
    public function readFor(ResourceReference $member, string $client): array
    {
        if (!$this->grants->allows($member, $client)) {
            throw AccessDenied::to($client, $member->toString());
        }

        $catalog = $this->catalog();

        return array_values(array_filter(
            $this->awards->of($member),
            static fn (Award $award): bool => !$catalog->has($award->badge) || !$catalog->get($award->badge)->draft,
        ));
    }

    /**
     * What the member's activity brought to the badges, those they have not earned, hidden or withdrawn from the
     * catalog included: for an export.
     *
     * @return list<Contribution>
     */
    public function contributions(ResourceReference $member): array
    {
        return $this->progress->ofMember($member);
    }

    /**
     * Erases the member: their awards, the contributions of their activity, their profile and their consents.
     */
    public function erase(ResourceReference $member): Erasure
    {
        // What lets others read goes first: an erasure stopped halfway leaves nothing open.
        $grants = $this->grants->eraseMember($member);
        $profile = $this->profiles->erase($member);

        return new Erasure($this->awards->eraseMember($member), $this->progress->eraseMember($member), $grants, $profile);
    }

    /**
     * The badge, unless it is a draft and the member is not on the team.
     *
     * @throws UnknownBadge
     */
    private function visible(ResourceReference $member, string $code): Badge
    {
        $badge = $this->catalog()->get($code);

        if ($badge->draft && !$this->onTeam($member)) {
            throw UnknownBadge::named($code);
        }

        return $badge;
    }

    private function onTeam(ResourceReference $member): bool
    {
        return true === $this->team?->includes($member);
    }

    /**
     * The badges of these codes that the member holds, that the catalog still has and that are not drafts.
     *
     * @param list<string> $codes
     * @param list<string> $held
     *
     * @return list<Badge>
     */
    private function public(array $codes, array $held): array
    {
        $badges = [];

        foreach ($codes as $code) {
            if (\in_array($code, $held, true) && $this->catalog()->has($code) && !$this->catalog()->get($code)->draft) {
                $badges[] = $this->catalog()->get($code);
            }
        }

        return $badges;
    }

    /**
     * @throws UnknownBadge
     * @throws NotEarned
     */
    private function earned(ResourceReference $member, string $code): string
    {
        if (!$this->has($member, $code)) {
            throw NotEarned::badge($code, $member->toString());
        }

        return $code;
    }
}
