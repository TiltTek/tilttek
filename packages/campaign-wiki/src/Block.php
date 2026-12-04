<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Identifier;
use Tilttek\CampaignWiki\Internal\Text;

/**
 * A block of a page: its text, which the application renders and the library reads only for its mentions, and the
 * secret that hides it — a secret of the campaign's knowledge — or none, for a block every reader sees.
 */
final readonly class Block
{
    /** The most mentions one block holds. */
    public const int MAX_MENTIONS = 200;

    /** @var list<string|Mention> */
    private array $parts;

    /** @var list<string> */
    private array $mentionKeys;

    /**
     * @param string      $id     its identifier, unique in its page
     * @param string      $text   1 to 20 000 characters, its mentions written `[[Name]]` or `[[Name|text shown]]`
     * @param string|null $secret the secret a reader must know to see the block, or null for every reader
     *
     * @throws InvalidWiki when an identifier or the text is out of its shape, or the text holds more than 200 mentions
     */
    public function __construct(public string $id, public string $text, public ?string $secret = null)
    {
        Identifier::check($id, 'a block');
        Text::block($text);

        if (null !== $secret) {
            Identifier::check($secret, 'a secret');
        }

        $parts = Mentions::split($text);
        $mentions = 0;
        $keys = [];

        foreach ($parts as $part) {
            if ($part instanceof Mention) {
                ++$mentions;
                $keys[$part->key] = $part->key;
            }
        }

        if ($mentions > self::MAX_MENTIONS) {
            throw InvalidWiki::because(\sprintf('A block holds %d mentions at most.', self::MAX_MENTIONS));
        }

        $this->parts = $parts;
        $this->mentionKeys = array_values($keys);
    }

    /** Whether both hold the same identifier, text and secret. */
    public function equals(self $other): bool
    {
        return $this->id === $other->id && $this->text === $other->text && $this->secret === $other->secret;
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
     * The keys of the names the block mentions, each once, in the order first mentioned.
     *
     * @return list<string>
     */
    public function mentionKeys(): array
    {
        return $this->mentionKeys;
    }
}
