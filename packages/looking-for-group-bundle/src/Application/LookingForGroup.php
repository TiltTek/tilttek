<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Application;

use Closure;
use Phil\Listings\Exception\ForbiddenTransition;
use Phil\Listings\Exception\InvalidListing;
use Phil\Listings\Exception\ListingsException;
use Phil\Listings\Exception\ResponseRefused;
use Phil\Listings\Exception\UnknownKind;
use Phil\Listings\Listing;
use Phil\Listings\ListingId;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\Response;
use Phil\Listings\ResponseId;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\AcceptanceMode;
use Phil\MatchmakingBundle\Domain\Exception\MatchmakingException;
use Phil\MatchmakingBundle\Domain\Exception\ParticipationRefused;
use Phil\MatchmakingBundle\Domain\Exception\UnknownListing;
use Phil\MatchmakingBundle\Domain\PartnerMatch;
use Phil\MatchmakingBundle\Domain\PartnerQuery;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Psr\Clock\ClockInterface;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\Exception\SafetyToolRequired;
use Tilttek\LookingForGroup\Exception\UnknownSystem;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\TableTemplate;
use Tilttek\LookingForGroupBundle\Domain\Contract\UnitOfWork;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroupBundle\Domain\TableMatch;
use Tilttek\LookingForGroupBundle\Domain\TableMatches;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\RpgSystems\Systems;

/**
 * Finding players, or a table, as matchmaking of phil/matchmaking-bundle: a post is a search for partners whose
 * criteria say the game, and a search keeps the posts whose week meets the searcher's, the most shared minutes first.
 *
 * Posting and editing go through here, so that a listing's criteria and its details never part, and so that a table
 * meets the site's {@see SafetyToolPolicy}; submitting, accepting, declining and the sweep are the bundle's own steps,
 * called on {@see Matchmaking}. A campaign takes applications unless its author says otherwise; applying and
 * withdrawing go through here, so that the message stays with the response and goes with it.
 *
 * With a {@see UnitOfWork}, a listing and its details, or a response and its message, are written together or not at
 * all; without one, repeating `post()` or `edit()` after a failure completes it. It keeps no state between calls and
 * is safe in a long-running worker.
 */
final readonly class LookingForGroup
{
    public function __construct(
        private Matchmaking $matchmaking,
        private TableDetailsStore $details,
        private ApplicationMessages $messages,
        private Systems $systems,
        private ClockInterface $clock,
        private SafetyToolPolicy $safetyToolPolicy,
        private PostRecords $records,
        private ?UnitOfWork $unitOfWork = null,
    ) {
    }

    /**
     * Whether the form should suggest a safety tool to these details before they are posted.
     */
    public function suggestsSafetyTool(TableDetails $details): bool
    {
        return $this->safetyToolPolicy->suggests($details);
    }

    /**
     * A new post, a draft until it is submitted to the bundle. Without an acceptance mode, a campaign takes
     * applications and anything else the site's mode.
     *
     * @throws UnknownSystem
     * @throws SafetyToolRequired
     * @throws ParticipationRefused
     * @throws InvalidListing
     */
    public function post(ListingId $id, MemberId $author, Title $title, TableDetails $details, Location $location, ?int $minimumAge = null, ?AcceptanceMode $acceptance = null): Listing
    {
        $this->expectPostable($details);

        return $this->together(fn (): Listing => $this->described(
            $this->matchmaking->draft($id, $author, $title, $details->criteria(), $location, $minimumAge, $acceptance ?? $this->acceptanceFor($details)),
            $details,
        ));
    }

    /**
     * A new post from a template, at the template's times or at the ones given.
     *
     * @throws UnknownSystem
     * @throws SafetyToolRequired
     * @throws ParticipationRefused
     * @throws InvalidListing
     */
    public function postFromTemplate(ListingId $id, MemberId $author, TableTemplate $template, Location $location, ?Availability $availability = null, ?int $minimumAge = null, ?AcceptanceMode $acceptance = null): Listing
    {
        return $this->post($id, $author, $template->title, $template->details($availability), $location, $minimumAge, $acceptance);
    }

    /**
     * The acceptance mode is kept unless one is given: a table that becomes a campaign keeps the mode it had.
     *
     * @throws UnknownSystem
     * @throws SafetyToolRequired
     * @throws UnknownListing
     * @throws ParticipationRefused
     * @throws ForbiddenTransition
     * @throws InvalidListing
     */
    public function edit(ListingId $id, Title $title, TableDetails $details, Location $location, ?int $minimumAge = null, ?AcceptanceMode $acceptance = null): Listing
    {
        $this->expectPostable($details);

        return $this->together(fn (): Listing => $this->described(
            $this->matchmaking->edit($id, $title, $details->criteria(), $location, $minimumAge, $acceptance),
            $details,
        ));
    }

    /**
     * Deletes the details of a post and the messages of its applications: the application calls it when it deletes the
     * listing. A post forgotten while its listing stays is found by no search.
     */
    public function forget(ListingId $id): void
    {
        $this->together(function () use ($id): void {
            $this->records->forgetPost($id);
        });
    }

    /**
     * The tables for beginners that fit a newcomer's answers. When none fits, {@see self::requestTable()} posts the
     * reverse request; the application asks the newcomer first.
     *
     * @throws UnknownSystem
     * @throws ParticipationRefused
     */
    public function onboard(MemberId $newcomer, OnboardingAnswers $answers): TableMatches
    {
        return $this->search($newcomer, $answers->search());
    }

    /**
     * The reverse request: the newcomer's answers posted and submitted as a search for a table, which game masters
     * answer.
     *
     * @throws InvalidPost          when the answers name no system
     * @throws UnknownSystem
     * @throws ParticipationRefused
     * @throws InvalidListing
     * @throws ForbiddenTransition
     */
    public function requestTable(ListingId $id, MemberId $newcomer, Title $title, OnboardingAnswers $answers, Location $location, ?int $minimumAge = null): Listing
    {
        return $this->together(function () use ($id, $newcomer, $title, $answers, $location, $minimumAge): Listing {
            $this->post($id, $newcomer, $title, $answers->reverseRequest(), $location, $minimumAge);

            return $this->matchmaking->submit($id);
        });
    }

    /**
     * The campaign directory: the campaigns the searcher may apply to, by system and language, newest first.
     *
     * @param list<string> $systems
     * @param list<string> $languages
     *
     * @throws InvalidPost
     * @throws UnknownSystem
     * @throws ParticipationRefused
     */
    public function campaigns(MemberId $searcher, PlacePreference $place, array $systems = [], array $languages = [], int $limit = PartnerQuery::DEFAULT_RESULTS): TableMatches
    {
        return $this->search($searcher, new TableSearch(PostKind::Table, $place, $systems, $languages, limit: $limit, format: GameFormat::Campaign));
    }

    /**
     * The applicant answers a post with a message for its author. A post taken at once introduces them on the spot;
     * the message is kept all the same.
     *
     * The message is written before the response, so that a message that cannot be kept sends no response and
     * announces no introduction. A response identifier that carries a message already is refused: each application
     * takes a new one.
     *
     * Without a {@see UnitOfWork}, a refusal deletes the message; any other failure may come after the response was
     * sent, or even accepted, so the message stays, for its author or for the purge.
     *
     * @throws InvalidPost          when the response has a message already
     * @throws UnknownListing
     * @throws ParticipationRefused
     * @throws ResponseRefused
     * @throws UnknownKind
     * @throws ForbiddenTransition
     */
    public function apply(ListingId $id, ResponseId $response, MemberId $applicant, ApplicationMessage $message): Response
    {
        $send = function () use ($id, $response, $applicant, $message): Response {
            // Of two applications at the same instant, the second stops here: the message of the first stays.
            if (!$this->records->applied($response, $id, $applicant)) {
                throw InvalidPost::because('This response identifier is taken; an application takes a new one.');
            }

            $this->messages->save($response, $message);

            return $this->matchmaking->respond($id, $response, $applicant);
        };

        if ($this->unitOfWork instanceof UnitOfWork) {
            return $this->unitOfWork->run($send);
        }

        try {
            return $send();
        } catch (ListingsException|MatchmakingException $refusal) {
            $this->records->forgetApplication($response);

            throw $refusal;
        }
    }

    /**
     * The applicant takes their response back, and its message goes with it. `Matchmaking::withdraw()` called instead
     * leaves the message of a pending application until the purge.
     *
     * @throws UnknownListing
     * @throws ForbiddenTransition
     */
    public function withdraw(Response $response): Response
    {
        return $this->together(function () use ($response): Response {
            $withdrawn = $this->matchmaking->withdraw($response);
            $this->records->forgetApplication($response->id);

            return $withdrawn;
        });
    }

    /**
     * It checks no right: the application shows the message to the applicant and to the author of the post only.
     */
    public function applicationMessage(ResponseId $response): ?ApplicationMessage
    {
        return $this->messages->get($response);
    }

    /**
     * The other tables posted from the same template as this one, that the searcher may answer.
     *
     * @throws InvalidPost          when the limit is out of bounds
     * @throws ParticipationRefused
     */
    public function otherTablesOf(MemberId $searcher, ListingId $id, PlacePreference $place, int $limit = PartnerQuery::DEFAULT_RESULTS): TableMatches
    {
        if ($limit < 1 || $limit > PartnerQuery::MAX_RESULTS) {
            throw InvalidPost::because(\sprintf('A search shows 1 to %d posts; %d is out of bounds.', PartnerQuery::MAX_RESULTS, $limit));
        }

        $template = $this->details->get($id)?->template;

        if (null === $template) {
            return new TableMatches([]);
        }

        // The search may find the table itself: it reads all it may, and the limit applies once the table is left out.
        $found = $this->search($searcher, new TableSearch(PostKind::Table, $place, limit: PartnerQuery::MAX_RESULTS, template: $template));
        $others = array_filter($found->matches, static fn (TableMatch $match): bool => !$match->listing->listing->equals($id));

        return new TableMatches(\array_slice($others, 0, $limit), $found->partial);
    }

    /**
     * The posts the searcher may answer that meet the search. When the searcher gave an availability, a post that gave
     * one too is kept only if they share the minimum overlap, and the posts come by shared minutes, those without an
     * availability last; otherwise newest first.
     *
     * The bundle reads at most {@see PartnerQuery::MAX_RESULTS} matches before the weeks are compared, so that a
     * search stays bounded: when it had that many to compare, the result says it is partial. So it is when listings
     * without details, those of an erased member, took the place of older posts.
     *
     * @throws UnknownSystem
     * @throws ParticipationRefused
     */
    public function search(MemberId $searcher, TableSearch $search): TableMatches
    {
        $this->expectKnown($search->systems);
        $wanted = $search->availability;
        $read = $wanted instanceof Availability ? PartnerQuery::MAX_RESULTS : $search->limit;
        $found = $this->matchmaking->search($searcher, new PartnerQuery($search->criteria(), $search->place, $read));
        $detailsOf = $this->details->getMany(array_map(static fn (PartnerMatch $match): ListingId => $match->listing, $found));
        $now = $this->clock->now();
        $ranked = [];
        $unranked = [];

        foreach ($found as $listing) {
            $details = $detailsOf[$listing->listing->value] ?? null;

            if (!$details instanceof TableDetails) {
                continue;
            }

            if (!$wanted instanceof Availability || !$details->availability instanceof Availability) {
                $unranked[] = new TableMatch($listing, $details, null);

                continue;
            }

            $overlap = $wanted->overlapWith($details->availability, $now);

            if ($overlap >= $search->minimumOverlap) {
                $ranked[] = new TableMatch($listing, $details, $overlap);
            }
        }

        usort($ranked, static fn (TableMatch $one, TableMatch $other): int => $other->overlapMinutes <=> $one->overlapMinutes);

        $matches = \array_slice([...$ranked, ...$unranked], 0, $search->limit);

        return new TableMatches($matches, $read === \count($found) && ($wanted instanceof Availability || \count($matches) < $search->limit));
    }

    private function described(Listing $listing, TableDetails $details): Listing
    {
        $this->details->save($listing->id, $details);
        $this->records->posted($listing->id, $listing->author);

        return $listing;
    }

    /**
     * @template T
     *
     * @param Closure(): T $writes
     *
     * @return T
     */
    private function together(Closure $writes): mixed
    {
        return $this->unitOfWork instanceof UnitOfWork ? $this->unitOfWork->run($writes) : $writes();
    }

    private function acceptanceFor(TableDetails $details): ?AcceptanceMode
    {
        return PostKind::Table === $details->kind && GameFormat::Campaign === $details->format ? AcceptanceMode::Application : null;
    }

    private function expectPostable(TableDetails $details): void
    {
        $this->expectKnown($details->systems);
        $this->safetyToolPolicy->expect($details);
    }

    /**
     * @param list<string> $systems
     */
    private function expectKnown(array $systems): void
    {
        foreach ($systems as $system) {
            if (!$this->systems->has($system)) {
                throw UnknownSystem::of($system);
            }
        }
    }
}
