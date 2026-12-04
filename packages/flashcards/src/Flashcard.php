<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Phil\SpacedRepetition\Card;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

/**
 * One card to learn: what its front asks and what its back answers, by locale, with the source and licence it was
 * drawn from.
 *
 * Its identifier is the identifier of its schedule in `phil/spaced-repetition`: it names where the card comes from —
 * `rule/srd-5.2@5.2.1:condition.prone`, `table/srd-5.2/armor/plate/ac` —, so that a card drawn again from the same rule
 * keeps its schedule. Immutable.
 */
final readonly class Flashcard
{
    /** The longest identifier, the longest a schedule takes. */
    public const int MAX_ID_BYTES = Card::MAX_ID_BYTES;

    /** What ends the identifier of a reverse card. */
    public const string REVERSE_SUFFIX = '~reverse';

    private const string ID = '/^[A-Za-z][A-Za-z0-9._:@+~\/-]*$/D';

    private const string KEY = '/^[a-z0-9](?:[a-z0-9_-]|\.(?=[a-z0-9])){0,95}$/D';

    private const int MAX_PAGE_CHARS = 100;

    /**
     * @param string       $id       1 to 255 bytes, a letter first, of ASCII letters, digits, `.`, `_`, `:`, `@`, `+`, `~`, `/` and `-`
     * @param Translations $front    what the card asks, by locale, never empty
     * @param Translations $back     what it answers, by locale, never empty
     * @param ?string      $category a key to group cards, `condition`, `armor`
     * @param ?string      $system   the key of the game system the card belongs to, `srd-5.2`
     * @param ?string      $page     where the material is printed in its source, `p. 254`
     *
     * @throws InvalidFlashcard
     */
    public function __construct(
        public string $id,
        public CardKind $kind,
        public Translations $front,
        public Translations $back,
        public Provenance $provenance,
        public ?string $category = null,
        public ?string $system = null,
        public ?string $page = null,
    ) {
        if (\strlen($id) > self::MAX_ID_BYTES || 1 !== preg_match(self::ID, $id)) {
            throw InvalidFlashcard::because(\sprintf('The identifier "%s" of a card must be 1 to %d bytes, a letter first, of ASCII letters, digits, ".", "_", ":", "@", "+", "~", "/" or "-".', $id, self::MAX_ID_BYTES));
        }

        if ($front->isEmpty() || $back->isEmpty()) {
            throw InvalidFlashcard::because(\sprintf('The card "%s" has an empty front or back.', $id));
        }

        foreach (['category' => $category, 'system' => $system] as $what => $key) {
            if (null !== $key && 1 !== preg_match(self::KEY, $key)) {
                throw InvalidFlashcard::because(\sprintf('The %s "%s" of the card "%s" must be 1 to 96 lowercase letters, digits, "_", "-" or single dots between them.', $what, $key, $id));
            }
        }

        if (null !== $page && ('' === trim($page) || !mb_check_encoding($page, 'UTF-8') || mb_strlen($page) > self::MAX_PAGE_CHARS || 1 === preg_match('/[\x00-\x1F\x7F]/', $page))) {
            throw InvalidFlashcard::because(\sprintf('The page of the card "%s" must be 1 to %d characters of UTF-8 on one line.', $id, self::MAX_PAGE_CHARS));
        }
    }

    /**
     * A card the application writes itself, identified `custom/<key>`.
     *
     * @param string $key 1 to 96 lowercase letters, digits, `_`, `-` or single dots between them
     *
     * @throws InvalidFlashcard
     */
    public static function custom(string $key, Translations $front, Translations $back, Provenance $provenance, ?string $category = null, ?string $system = null): self
    {
        if (1 !== preg_match(self::KEY, $key)) {
            throw InvalidFlashcard::because(\sprintf('The key "%s" of a card must be 1 to 96 lowercase letters, digits, "_", "-" or single dots between them.', $key));
        }

        return new self('custom/'.$key, CardKind::Custom, $front, $back, $provenance, $category, $system);
    }

    /**
     * The front a reader of a locale sees, with the fallbacks of `Translations::in()`.
     */
    public function front(string $locale = 'en'): string
    {
        return (string) $this->front->in($locale);
    }

    /**
     * The back a reader of a locale sees, with the fallbacks of `Translations::in()`.
     */
    public function back(string $locale = 'en'): string
    {
        return (string) $this->back->in($locale);
    }

    /**
     * The same card asked the other way: front and back swapped, the identifier ending in `~reverse`. The reverse of a
     * reverse card is the forward card.
     *
     * @throws InvalidFlashcard when the identifier grows beyond 255 bytes
     */
    public function reversed(): self
    {
        $id = $this->isReverse()
            ? substr($this->id, 0, -\strlen(self::REVERSE_SUFFIX))
            : $this->id.self::REVERSE_SUFFIX;

        return new self($id, $this->kind, $this->back, $this->front, $this->provenance, $this->category, $this->system, $this->page);
    }

    public function isReverse(): bool
    {
        return str_ends_with($this->id, self::REVERSE_SUFFIX);
    }

    /**
     * A digest of what the card asks and answers in every locale: when it changes, the card teaches something else
     * under the same identifier, and the application may send its schedule back to new.
     */
    public function fingerprint(): string
    {
        $front = $this->front->texts;
        $back = $this->back->texts;
        ksort($front, \SORT_STRING);
        ksort($back, \SORT_STRING);

        return hash('xxh128', json_encode([$front, $back], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
    }
}
