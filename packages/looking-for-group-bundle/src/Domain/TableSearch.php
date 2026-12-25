<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

use Phil\Listings\Criteria;
use Phil\Listings\Criterion;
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
 * What a searcher looks for: posts of one kind, playing one of the systems and one of the languages given, where they
 * are ready to play, with room for their group, for beginners when asked, using one of the safety tools given, playing
 * at least some minutes of the week they can, in one format, from one template. A value left empty does not filter.
 */
final readonly class TableSearch
{
    public const int DEFAULT_MINIMUM_OVERLAP = 60;

    /** @var list<string> */
    public array $systems;

    /** @var list<string> */
    public array $languages;

    /** @var list<SafetyTool> */
    public array $safetyTools;

    public ?string $template;

    /**
     * @param list<string>     $systems        keys of tilttek/rpg-systems, any of them; none for every system
     * @param list<string>     $languages      BCP 47 tags, any of them; none for every language
     * @param ?Seats           $seats          the searcher's group looking for a table, or the seats their table has
     *                                         open looking for players
     * @param list<SafetyTool> $safetyTools    any of them; none for every table
     * @param int              $minimumOverlap the minutes of the week a post with an availability shares at least
     *                                         with the searcher's
     * @param ?GameFormat      $format         only the posts that declared this format
     * @param ?string          $template       only the posts made from the template of this key
     *
     * @throws InvalidPost
     */
    public function __construct(
        public PostKind $sought,
        public PlacePreference $place,
        array $systems = [],
        array $languages = [],
        public ?Seats $seats = null,
        public bool $forBeginners = false,
        array $safetyTools = [],
        public ?Availability $availability = null,
        public int $minimumOverlap = self::DEFAULT_MINIMUM_OVERLAP,
        public int $limit = PartnerQuery::DEFAULT_RESULTS,
        public ?GameFormat $format = null,
        ?string $template = null,
    ) {
        $this->systems = Values::systems($systems, 0);
        $this->languages = Values::languages($languages, 0);
        $this->safetyTools = Values::tools($safetyTools);
        $this->template = null === $template ? null : Values::templateKey($template);

        if ($minimumOverlap < 1 || $minimumOverlap > Availability::MINUTES_PER_WEEK) {
            throw InvalidPost::because(\sprintf('A minimum overlap is 1 to %d minutes of a week; %d is out of bounds.', Availability::MINUTES_PER_WEEK, $minimumOverlap));
        }

        if ($limit < 1 || $limit > PartnerQuery::MAX_RESULTS) {
            throw InvalidPost::because(\sprintf('A search shows 1 to %d posts; %d is out of bounds.', PartnerQuery::MAX_RESULTS, $limit));
        }
    }

    public function criteria(): Criteria
    {
        $criteria = [Criterion::choice(TableDetails::KIND, [$this->sought->value])];

        if ([] !== $this->systems) {
            $criteria[] = Criterion::choice(TableDetails::SYSTEM, $this->systems);
        }

        if ([] !== $this->languages) {
            $criteria[] = Criterion::choice(TableDetails::LANGUAGE, Values::languageChoices($this->languages));
        }

        if ($this->seats instanceof Seats) {
            $criteria[] = $this->seats->wantedIn($this->sought);
        }

        if ($this->forBeginners) {
            $criteria[] = Criterion::flag(TableDetails::BEGINNERS, true);
        }

        if ([] !== $this->safetyTools) {
            $criteria[] = Criterion::choice(TableDetails::SAFETY, Values::toolValues($this->safetyTools));
        }

        if ($this->format instanceof GameFormat) {
            $criteria[] = Criterion::choice(TableDetails::FORMAT, [$this->format->value]);
        }

        if (null !== $this->template) {
            $criteria[] = Criterion::choice(TableDetails::TEMPLATE, [$this->template]);
        }

        return Criteria::of($criteria);
    }
}
