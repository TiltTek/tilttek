<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * One part an appendix adds after a sheet: a title, a text for the player, perhaps none yet, and the notes only the
 * team's copy prints.
 */
final readonly class Insert
{
    public const int MAX_TEXT = 100_000;

    public const int MAX_NOTES = 10;

    /**
     * @param list<string> $teamNotes
     *
     * @throws InvalidLarpCharacters when the source is not an identifier, the title not one line, a text or a note
     *                               blank or longer than `MAX_TEXT` characters, or there are more than `MAX_NOTES`
     *                               notes
     */
    public function __construct(
        public string $source,
        public string $title,
        public ?string $text = null,
        public array $teamNotes = [],
    ) {
        Text::identifier($source, 'The source of an insert');
        Text::line($title, 'The title of an insert');

        if (null !== $text && !Text::isText($text, self::MAX_TEXT)) {
            throw InvalidLarpCharacters::because(\sprintf('The text of an insert is 1 to %d characters, not blank.', self::MAX_TEXT));
        }

        if (\count($teamNotes) > self::MAX_NOTES) {
            throw InvalidLarpCharacters::because(\sprintf('An insert holds %d team notes at most.', self::MAX_NOTES));
        }

        foreach ($teamNotes as $note) {
            if (!Text::isText($note, self::MAX_TEXT)) {
                throw InvalidLarpCharacters::because(\sprintf('A team note of an insert is 1 to %d characters, not blank.', self::MAX_TEXT));
            }
        }
    }

    /**
     * The insert as the players' copy prints it.
     */
    public function withoutTeamNotes(): self
    {
        return new self($this->source, $this->title, $this->text);
    }
}
