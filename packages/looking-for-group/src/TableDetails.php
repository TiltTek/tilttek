<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Phil\Listings\Criteria;
use Phil\Listings\Criterion;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\TableSafety\SafetyTool;

/**
 * What a post says of the game: who posts, the systems, the languages, the seats, whether it is for beginners — a
 * table that welcomes them, or players who are —, the safety tools of the table, when it plays, whether it is a
 * one-shot or a campaign, and the template it was posted from.
 *
 * The values a search filters on become criteria of the listing; the availability stays with the details, since
 * comparing two weeks across time zones is no criterion of phil/listings.
 */
final readonly class TableDetails
{
    public const string KIND = 'lfg.kind';

    public const string SYSTEM = 'lfg.system';

    public const string LANGUAGE = 'lfg.language';

    public const string BEGINNERS = 'lfg.beginners';

    public const string SAFETY = 'lfg.safety';

    public const string FORMAT = 'lfg.format';

    public const string TEMPLATE = 'lfg.template';

    /** @var list<string> */
    public array $systems;

    /** @var list<string> */
    public array $languages;

    /** @var list<SafetyTool> */
    public array $safetyTools;

    public ?string $template;

    /**
     * @param list<string>     $systems     keys of tilttek/rpg-systems, one to {@see Values::MAX_SYSTEMS}
     * @param list<string>     $languages   BCP 47 tags, one to {@see Values::MAX_LANGUAGES}
     * @param list<SafetyTool> $safetyTools the tools the table uses, none when it names none
     * @param ?GameFormat      $format      the format a table plays, or players look for; none when either
     * @param ?string          $template    the key of the {@see TableTemplate} the post comes from
     *
     * @throws InvalidPost
     */
    public function __construct(
        public PostKind $kind,
        array $systems,
        array $languages,
        public Seats $seats,
        public bool $forBeginners = false,
        array $safetyTools = [],
        public ?Availability $availability = null,
        public ?GameFormat $format = null,
        ?string $template = null,
    ) {
        $this->systems = Values::systems($systems, 1);
        $this->languages = Values::languages($languages, 1);
        $this->safetyTools = Values::tools($safetyTools);
        $this->template = null === $template ? null : Values::templateKey($template);
    }

    public function criteria(): Criteria
    {
        $criteria = [
            Criterion::choice(self::KIND, [$this->kind->value]),
            Criterion::choice(self::SYSTEM, $this->systems),
            Criterion::choice(self::LANGUAGE, Values::languageChoices($this->languages)),
            $this->seats->listedAs($this->kind),
            Criterion::flag(self::BEGINNERS, $this->forBeginners),
        ];

        if ([] !== $this->safetyTools) {
            $criteria[] = Criterion::choice(self::SAFETY, Values::toolValues($this->safetyTools));
        }

        if ($this->format instanceof GameFormat) {
            $criteria[] = Criterion::choice(self::FORMAT, [$this->format->value]);
        }

        if (null !== $this->template) {
            $criteria[] = Criterion::choice(self::TEMPLATE, [$this->template]);
        }

        return Criteria::of($criteria);
    }
}
