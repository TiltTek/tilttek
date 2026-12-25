<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

use Phil\MatchmakingBundle\Domain\PartnerQuery;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;
use Tilttek\TableSafety\SafetyTool;

/**
 * What a newcomer answers to the questionnaire of first steps, as on StartPlaying: the languages they play in, how
 * many come, where, and, when they know, the systems, the times, the safety tools and the format they want.
 *
 * The answers search the tables that welcome beginners; when none fits, the same answers become the reverse request,
 * a post of players that game masters answer.
 */
final readonly class OnboardingAnswers
{
    /** @var list<string> */
    public array $languages;

    /** @var list<string> */
    public array $systems;

    /** @var list<SafetyTool> */
    public array $safetyTools;

    /**
     * @param list<string>     $languages   BCP 47 tags, one to {@see Values::MAX_LANGUAGES}
     * @param Seats            $party       the newcomer and those who come with them
     * @param list<string>     $systems     keys of tilttek/rpg-systems; none when the newcomer has no idea yet
     * @param list<SafetyTool> $safetyTools
     *
     * @throws InvalidPost
     */
    public function __construct(
        array $languages,
        public Seats $party,
        public PlacePreference $place,
        array $systems = [],
        public ?Availability $availability = null,
        array $safetyTools = [],
        public ?GameFormat $format = null,
    ) {
        $this->languages = Values::languages($languages, 1);
        $this->systems = Values::systems($systems, 0);
        $this->safetyTools = Values::tools($safetyTools);
    }

    /**
     * The tables that welcome beginners and fit the answers.
     *
     * @throws InvalidPost when the limit is out of bounds
     */
    public function search(int $limit = PartnerQuery::DEFAULT_RESULTS): TableSearch
    {
        return new TableSearch(PostKind::Table, $this->place, $this->systems, $this->languages, $this->party, true, $this->safetyTools, $this->availability, limit: $limit, format: $this->format);
    }

    /**
     * The post of players the answers make when no table fits.
     *
     * @throws InvalidPost when the newcomer named no system: game masters answer a request for a game
     */
    public function reverseRequest(): TableDetails
    {
        return new TableDetails(PostKind::Players, $this->systems, $this->languages, $this->party, true, $this->safetyTools, $this->availability, $this->format);
    }
}
