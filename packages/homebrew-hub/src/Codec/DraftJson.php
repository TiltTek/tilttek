<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Codec;

use JsonException;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Licence;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Rule;

/**
 * A draft as a JSON document, to export a release as a content pack and import it on another hub or as the start of a
 * homebrew. The document names its format and version; reading it refuses any other, any key it does not know, any
 * value of the wrong type, and a document larger than 512 KiB or nested deeper than the format.
 */
final readonly class DraftJson
{
    /** The name of the format. */
    public const string FORMAT = 'tilttek.homebrew-hub.draft';

    /** The version of the format this codec writes and reads. */
    public const int VERSION = 1;

    /** The most bytes of a document read. */
    public const int MAX_BYTES = 524_288;

    private const int DEPTH = 4;

    private const array KEYS = ['format', 'version', 'title', 'summary', 'tags', 'licence', 'system', 'variants', 'note', 'rules'];

    private const array RULE_KEYS = ['id', 'title', 'text', 'category'];

    /**
     * The draft as a JSON document.
     */
    public function encode(Draft $draft): string
    {
        return json_encode(['format' => self::FORMAT, 'version' => self::VERSION, ...$draft->toArray()], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRETTY_PRINT);
    }

    /**
     * The draft a JSON document holds.
     *
     * @throws InvalidHomebrew when the document is too large, is not JSON, is not of the format and its version, or a
     *                         value is out of its shape or its bounds
     */
    public function decode(string $json): Draft
    {
        if (\strlen($json) > self::MAX_BYTES) {
            throw InvalidHomebrew::because(\sprintf('A draft document is %d bytes at most.', self::MAX_BYTES));
        }

        try {
            $document = json_decode($json, true, self::DEPTH, \JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw InvalidHomebrew::because('A draft document is a JSON object of the draft format.', $jsonException);
        }

        $document = $this->object($document, self::KEYS, 'A draft document');
        if (self::FORMAT !== ($document['format'] ?? null) || self::VERSION !== ($document['version'] ?? null)) {
            throw InvalidHomebrew::because(\sprintf('A draft document is of the format %s, version %d.', self::FORMAT, self::VERSION));
        }

        $licence = Licence::tryFrom($this->string($document, 'licence') ?? '') ?? throw InvalidHomebrew::because('The licence of a draft is one the hub knows.');
        $rules = [];
        foreach ($this->list($document, 'rules') as $rule) {
            $rule = $this->object($rule, self::RULE_KEYS, 'A rule of a draft');
            try {
                $rules[] = new Rule($this->string($rule, 'id') ?? '', $this->string($rule, 'title') ?? '', $this->string($rule, 'text') ?? '', $this->string($rule, 'category'));
            } catch (InvalidRules $invalid) {
                throw InvalidHomebrew::because($invalid->getMessage(), $invalid);
            }
        }

        return new Draft(
            $this->string($document, 'title') ?? '',
            $rules,
            $licence,
            $this->strings($document, 'variants'),
            $this->string($document, 'system'),
            $this->string($document, 'note'),
            $this->string($document, 'summary'),
            $this->strings($document, 'tags'),
        );
    }

    /**
     * @param list<string> $keys
     *
     * @return array<string, mixed>
     *
     * @throws InvalidHomebrew when the value is not an object of those keys alone
     */
    private function object(mixed $value, array $keys, string $what): array
    {
        if (!\is_array($value) || array_is_list($value) && [] !== $value) {
            throw InvalidHomebrew::because(\sprintf('%s is a JSON object.', $what));
        }

        foreach (array_keys($value) as $key) {
            if (!\in_array($key, $keys, true)) {
                throw InvalidHomebrew::because(\sprintf('%s holds only the keys %s.', $what, implode(', ', $keys)));
            }
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @param array<string, mixed> $object
     *
     * @throws InvalidHomebrew when the value is neither a string nor null
     */
    private function string(array $object, string $key): ?string
    {
        $value = $object[$key] ?? null;
        if (null !== $value && !\is_string($value)) {
            throw InvalidHomebrew::because(\sprintf('The %s of a draft document is a string.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $object
     *
     * @return list<mixed>
     *
     * @throws InvalidHomebrew when the value is not a list
     */
    private function list(array $object, string $key): array
    {
        $value = $object[$key] ?? [];
        if (!\is_array($value) || !array_is_list($value)) {
            throw InvalidHomebrew::because(\sprintf('The %s of a draft document is a list.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $object
     *
     * @return list<string>
     *
     * @throws InvalidHomebrew when the value is not a list of strings
     */
    private function strings(array $object, string $key): array
    {
        $values = $this->list($object, $key);
        foreach ($values as $value) {
            if (!\is_string($value)) {
                throw InvalidHomebrew::because(\sprintf('The %s of a draft document is a list of strings.', $key));
            }
        }

        /** @var list<string> $values */
        return $values;
    }
}
