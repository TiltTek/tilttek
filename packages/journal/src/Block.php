<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\Journal\Internal\Text;

/**
 * A block of an entry: its text, which the application renders and the library reads only for its mentions, what it
 * holds, who reads it, the secret that hides it — a secret of the campaign's knowledge — and where its text comes from.
 */
final readonly class Block
{
    /** The most mentions one block holds. */
    public const int MAX_MENTIONS = 200;

    /** @var list<string|Mention> */
    private array $parts;

    /** @var list<string> */
    private array $mentionNames;

    /**
     * @param string      $id     its identifier, unique in its entry
     * @param string      $text   1 to 20 000 characters, its mentions written `[[Name]]` or `[[Name|text shown]]`
     * @param string|null $secret the secret a reader must know to see the block, or null for its whole audience
     * @param string|null $source what the block was assembled from — a roll, a card drawn, a quest — or null
     *
     * @throws InvalidJournal when an identifier or the text is out of its shape, or the text holds more than 200 mentions
     */
    public function __construct(
        public string $id,
        public string $text,
        public BlockKind $kind = BlockKind::Text,
        public Audience $audience = Audience::Everyone,
        public ?string $secret = null,
        public BlockOrigin $origin = BlockOrigin::Written,
        public ?string $source = null,
    ) {
        Identifier::check($id, 'a block');
        Text::block($text);

        if (null !== $secret) {
            Identifier::check($secret, 'a secret');
        }

        if (null !== $source) {
            Identifier::check($source, 'what a block was assembled from');
        }

        $parts = Mentions::split($text);
        $mentions = 0;
        $names = [];

        foreach ($parts as $part) {
            if ($part instanceof Mention) {
                ++$mentions;
                $names[$part->name] = $part->name;
            }
        }

        if ($mentions > self::MAX_MENTIONS) {
            throw InvalidJournal::because(\sprintf('A block holds %d mentions at most.', self::MAX_MENTIONS));
        }

        $this->parts = $parts;
        $this->mentionNames = array_values($names);
    }

    /** The same block, written by the writer of the entry: what accepting a proposed block gives. */
    public function accepted(): self
    {
        return new self($this->id, $this->text, $this->kind, $this->audience, $this->secret, BlockOrigin::Written, $this->source);
    }

    /** Whether both hold the same identifier, text, kind, audience, secret, origin and source. */
    public function equals(self $other): bool
    {
        return $this->id === $other->id
            && $this->text === $other->text
            && $this->kind === $other->kind
            && $this->audience === $other->audience
            && $this->secret === $other->secret
            && $this->origin === $other->origin
            && $this->source === $other->source;
    }

    /**
     * The text cut into its plain pieces and its mentions, in their order.
     *
     * @return list<string|Mention>
     */
    public function parts(): array
    {
        return $this->parts;
    }

    /**
     * The names the block mentions, each once as typed, in the order first mentioned: what an application notes as the
     * pages the entry tells of.
     *
     * @return list<string>
     */
    public function mentionNames(): array
    {
        return $this->mentionNames;
    }
}
