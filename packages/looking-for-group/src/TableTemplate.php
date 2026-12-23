<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Phil\Listings\Title;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\TableSafety\SafetyTool;

/**
 * A table a game master posts again and again: the same title and game, a new post each time. Every post made from it
 * carries its key, so that a post shows the other tables of the same game.
 */
final readonly class TableTemplate
{
    /** The tools of the introductory template: limits set before play, and a way to stop a scene during it. */
    public const array INTRODUCTORY_SAFETY_TOOLS = [SafetyTool::LinesAndVeils, SafetyTool::XCard];

    public string $key;

    /**
     * @param string $key a key of 1 to 64 lowercase letters, digits, ".", "_" or "-", the application's own
     *
     * @throws InvalidPost when the key is not one, or the details are not those of a table
     */
    public function __construct(
        string $key,
        public Title $title,
        public TableDetails $details,
    ) {
        $this->key = Values::templateKey($key);

        if (PostKind::Table !== $details->kind) {
            throw InvalidPost::because('A table template describes a table, not players.');
        }
    }

    /**
     * A ready-made one-shot for newcomers: beginners welcome, limits and a way to stop a scene named.
     *
     * @param list<string> $languages
     *
     * @throws InvalidPost
     */
    public static function introductory(string $key, Title $title, string $system, array $languages, Seats $seats, ?Availability $availability = null): self
    {
        return new self($key, $title, new TableDetails(PostKind::Table, [$system], $languages, $seats, true, self::INTRODUCTORY_SAFETY_TOOLS, $availability, GameFormat::OneShot));
    }

    /**
     * The details of a new post from this template, at the template's times or at the ones given.
     */
    public function details(?Availability $availability = null): TableDetails
    {
        $details = $this->details;

        return new TableDetails(
            $details->kind,
            $details->systems,
            $details->languages,
            $details->seats,
            $details->forBeginners,
            $details->safetyTools,
            $availability ?? $details->availability,
            $details->format,
            $this->key,
        );
    }
}
