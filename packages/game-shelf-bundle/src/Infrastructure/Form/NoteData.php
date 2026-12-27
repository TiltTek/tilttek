<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;

/**
 * A note as the form gives it, without its game, which the address of the page names.
 *
 * @internal
 */
final class NoteData
{
    public ?int $rating = null;

    public ?string $comment = null;

    /** The tags on one line, separated by ";". */
    public ?string $tags = null;

    public ?int $plays = 0;

    public static function of(Note $note): self
    {
        $data = new self();
        $data->rating = $note->rating;
        $data->comment = $note->comment;
        $data->tags = [] === $note->tags ? null : implode('; ', $note->tags);
        $data->plays = $note->plays;

        return $data;
    }

    /**
     * @throws InvalidShelf when a value is out of its bounds
     */
    public function note(string $game): Note
    {
        return new Note($game, $this->rating, $this->comment, $this->tags(), $this->plays ?? 0);
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $tags = $this->tags();

        if (\count($tags) > Note::MAX_TAGS) {
            Checks::refuse($context, 'tags', 'note.too_many_tags');
        } elseif (array_any($tags, static fn (string $tag): bool => mb_strlen($tag, 'UTF-8') > Note::MAX_TAG)) {
            Checks::refuse($context, 'tags', 'note.long_tag');
        }
    }

    /**
     * @return list<string> each once, in the order typed
     */
    private function tags(): array
    {
        $tags = array_map(trim(...), explode(';', $this->tags ?? ''));

        return array_values(array_unique(array_filter($tags, static fn (string $tag): bool => '' !== $tag)));
    }
}
