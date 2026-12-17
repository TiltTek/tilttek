<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use DateTimeImmutable;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\TableRules\RulebookVersion;

/**
 * A table that follows a homebrew: the release it adopted, which stays its own until the table adopts another, the
 * rules that release brought to the table's rules, who adopted it and when, and the version the store keeps it at.
 */
final readonly class Subscription
{
    /**
     * @param string       $table     the identifier of the table, as `tilttek/table-rules` knows it
     * @param string       $homebrew  the identifier of the homebrew
     * @param int          $release   the number of the release the table adopted
     * @param string       $adoptedBy the identifier of who adopted it
     * @param int          $version   the version the store keeps it at, 0 when never kept
     * @param list<string> $rules     the identifiers of the rules the release brought to the table's rules: the only
     *                                ones a later adoption or a drop of the homebrew replaces or takes out
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $table,
        public string $homebrew,
        public int $release,
        public DateTimeImmutable $adoptedAt,
        public string $adoptedBy,
        public int $version = 0,
        public array $rules = [],
    ) {
        Identifier::check($table, 'a table');
        Identifier::check($homebrew, 'a homebrew', Homebrew::MAX_ID);
        Identifier::check($adoptedBy, 'who adopted a homebrew');
        if ($release < 1 || $release > Homebrew::MAX_RELEASES) {
            throw InvalidHomebrew::because(\sprintf('The number of a release is 1 to %d.', Homebrew::MAX_RELEASES));
        }

        if ($version < 0) {
            throw InvalidHomebrew::because('The version of a subscription is 0 or more.');
        }

        if (\count($rules) > RulebookVersion::MAX_RULES) {
            throw InvalidHomebrew::because(\sprintf('A subscription holds %d rules at most.', RulebookVersion::MAX_RULES));
        }

        foreach ($rules as $rule) {
            Identifier::check($rule, 'a rule of a subscription');
        }
    }

    /**
     * The subscription moved to another release.
     *
     * @param list<string> $rules the identifiers of the rules that release brought to the table's rules
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function adopting(int $release, DateTimeImmutable $at, string $by, array $rules): self
    {
        return new self($this->table, $this->homebrew, $release, $at, $by, $this->version, $rules);
    }

    /**
     * The subscription at another version; for stores.
     *
     * @throws InvalidHomebrew when the version is negative
     */
    public function withVersion(int $version): self
    {
        return new self($this->table, $this->homebrew, $this->release, $this->adoptedAt, $this->adoptedBy, $version, $this->rules);
    }

    /**
     * @return array{table: string, homebrew: string, release: int, adoptedAt: string, adoptedBy: string, rules: list<string>}
     */
    public function toArray(): array
    {
        return [
            'table' => $this->table,
            'homebrew' => $this->homebrew,
            'release' => $this->release,
            'adoptedAt' => $this->adoptedAt->format(\DATE_ATOM),
            'adoptedBy' => $this->adoptedBy,
            'rules' => $this->rules,
        ];
    }
}
