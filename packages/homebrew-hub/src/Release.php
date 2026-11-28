<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use DateTimeImmutable;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\RulebookVersion;

/**
 * One published release of a homebrew, never changed once published: its content as a version of a table's rules —
 * its number, house rules, variants, game system, note, who published it and when — and the licence it is published
 * under.
 */
final readonly class Release
{
    /**
     * @throws InvalidHomebrew when the version has too high a number for a release
     */
    public function __construct(public RulebookVersion $version, public Licence $licence)
    {
        if ($version->number > Homebrew::MAX_RELEASES) {
            throw InvalidHomebrew::because(\sprintf('The number of a release is 1 to %d.', Homebrew::MAX_RELEASES));
        }
    }

    public function number(): int
    {
        return $this->version->number;
    }

    /**
     * @return list<Rule>
     */
    public function rules(): array
    {
        return $this->version->rules;
    }

    /**
     * @return list<string> sorted
     */
    public function variants(): array
    {
        return $this->version->variants;
    }

    public function system(): ?string
    {
        return $this->version->system;
    }

    public function note(): ?string
    {
        return $this->version->note;
    }

    public function publishedAt(): DateTimeImmutable
    {
        return $this->version->publishedAt;
    }

    public function publishedBy(): string
    {
        return $this->version->publishedBy;
    }

    /**
     * Whether the other release holds the same rules in the same order, the same variants, the same system and the same
     * licence; the number, the note and the moment do not count.
     */
    public function sameAs(self $other): bool
    {
        return $this->licence === $other->licence && $this->version->sameRulesAs($other->version);
    }

    /**
     * @return array{number: int, licence: string, rules: list<array{id: string, title: string, text: string, category: ?string}>, variants: list<string>, system: ?string, note: ?string, publishedAt: string, publishedBy: string}
     */
    public function toArray(): array
    {
        $version = $this->version->toArray();

        return [
            'number' => $version['number'],
            'licence' => $this->licence->value,
            'rules' => $version['rules'],
            'variants' => $version['variants'],
            'system' => $version['system'],
            'note' => $version['note'],
            'publishedAt' => $version['publishedAt'],
            'publishedBy' => $version['publishedBy'],
        ];
    }
}
