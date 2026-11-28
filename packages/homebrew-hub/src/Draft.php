<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\HomebrewHub\Internal\Text;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\RulebookVersion;

/**
 * What an author publishes, checked before it becomes a release: the title, a summary and the tags the hub lists the
 * homebrew under, the licence, and the content of a version of a table's rules — house rules, rule variants, the game
 * system and a note on what changed — within the bounds of `tilttek/table-rules`.
 */
final readonly class Draft
{
    /** The most characters of a title. */
    public const int MAX_TITLE = 120;

    /** The most characters of a summary. */
    public const int MAX_SUMMARY = 1_000;

    /** The most lines of a summary. */
    public const int MAX_SUMMARY_LINES = 20;

    /** The most tags. */
    public const int MAX_TAGS = 10;

    /** The most characters of a tag. */
    public const int MAX_TAG = 48;

    /**
     * The most characters of the identifier of a rule: a table that adopts the homebrew reads the rule under the
     * identifier of the homebrew, a dot, then the identifier of the rule, 128 characters at most.
     */
    public const int MAX_RULE_ID = Identifier::MAX_LENGTH - Homebrew::MAX_ID - 1;

    public string $title;

    public ?string $summary;

    /** @var list<string> sorted */
    public array $tags;

    /** @var list<Rule> */
    public array $rules;

    /** @var list<string> sorted */
    public array $variants;

    public ?string $note;

    /**
     * @param list<Rule>   $rules    in the order a table reads them, each identifier once
     * @param list<string> $variants the identifiers of the rule variants of the game system, each once
     * @param ?string      $system   the identifier of the game system the variants belong to
     * @param ?string      $note     what changed since the last release; an empty note is none
     * @param list<string> $tags     identifiers the hub lists the homebrew under, each once
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds, a rule or a variant is given twice, a rule
     *                         identifier is too long, or the draft holds neither rule nor variant
     */
    public function __construct(
        string $title,
        array $rules,
        public Licence $licence,
        array $variants = [],
        public ?string $system = null,
        ?string $note = null,
        ?string $summary = null,
        array $tags = [],
    ) {
        [$this->title, $this->summary, $this->tags] = self::listing($title, $summary, $tags);

        foreach ($rules as $rule) {
            if (\strlen($rule->id) > self::MAX_RULE_ID) {
                throw InvalidHomebrew::because(\sprintf('The identifier of a rule of a homebrew is %d characters at most.', self::MAX_RULE_ID));
            }
        }

        $version = $this->version(1, $rules, new DateTimeImmutable('@0', new DateTimeZone('UTC')), 'draft', $variants, $system, $note);
        $this->rules = $version->rules;
        $this->variants = $version->variants;
        $this->note = $version->note;
    }

    /**
     * The draft of a release as it was published, under another title and licence when they are given: the start of a
     * remix, or of the next release.
     *
     * @param list<string> $tags
     *
     * @throws InvalidHomebrew when the title, the summary or a tag is out of its shape or its bounds
     */
    public static function fromRelease(Release $release, string $title, ?Licence $licence = null, ?string $summary = null, array $tags = []): self
    {
        return new self(
            $title,
            $release->rules(),
            $licence ?? $release->licence,
            $release->variants(),
            $release->system(),
            null,
            $summary,
            $tags,
        );
    }

    /**
     * The draft as the version of a table's rules it becomes once published.
     *
     * @internal
     */
    public function toVersion(int $number, DateTimeImmutable $at, string $author): RulebookVersion
    {
        return $this->version($number, $this->rules, $at, $author, $this->variants, $this->system, $this->note);
    }

    /**
     * @return array{title: string, summary: ?string, tags: list<string>, licence: string, system: ?string, variants: list<string>, note: ?string, rules: list<array{id: string, title: string, text: string, category: ?string}>}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'summary' => $this->summary,
            'tags' => $this->tags,
            'licence' => $this->licence->value,
            'system' => $this->system,
            'variants' => $this->variants,
            'note' => $this->note,
            'rules' => array_map(static fn (Rule $rule): array => $rule->toArray(), $this->rules),
        ];
    }

    /**
     * The title, summary and tags a homebrew is listed under, checked: the title trimmed, an empty summary none, the
     * tags sorted.
     *
     * @param list<string> $tags
     *
     * @return array{string, ?string, list<string>}
     *
     * @throws InvalidHomebrew when the title, the summary or a tag is out of its shape or its bounds, or a tag is given
     *                         twice
     *
     * @internal
     */
    public static function listing(string $title, ?string $summary, array $tags): array
    {
        $title = Text::line($title, self::MAX_TITLE, 'the title of a homebrew');
        $summary = Text::optionalBlock($summary, self::MAX_SUMMARY, self::MAX_SUMMARY_LINES, 'the summary of a homebrew');
        if (\count($tags) > self::MAX_TAGS) {
            throw InvalidHomebrew::because(\sprintf('A homebrew has %d tags at most.', self::MAX_TAGS));
        }

        foreach ($tags as $tag) {
            Identifier::check($tag, 'a tag', self::MAX_TAG);
        }

        $sorted = array_unique($tags);
        if (\count($sorted) !== \count($tags)) {
            throw InvalidHomebrew::because('A tag is given twice.');
        }

        sort($sorted, \SORT_STRING);

        return [$title, $summary, $sorted];
    }

    /**
     * @param list<Rule>   $rules
     * @param list<string> $variants
     *
     * @throws InvalidHomebrew when the version of a table's rules refuses a value
     */
    private function version(int $number, array $rules, DateTimeImmutable $at, string $author, array $variants, ?string $system, ?string $note): RulebookVersion
    {
        try {
            return new RulebookVersion($number, $rules, $at, $author, $variants, $system, $note);
        } catch (InvalidRules $invalidRules) {
            throw InvalidHomebrew::because($invalidRules->getMessage(), $invalidRules);
        }
    }
}
