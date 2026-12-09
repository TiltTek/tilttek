<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * The stored form of a template: plain values for JSON or a database column, versioned, read back with every key
 * checked and the place of each refusal named.
 */
final readonly class TemplateCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'name', 'shape', 'ring', 'squares', 'images'];

    private const array RING_KEYS = ['colour', 'percent'];

    /**
     * @return array{version: int, name: string, shape: string, ring: array{colour: string, percent: int}|null, squares: int, images: list<string>}
     */
    public function toArray(Template $template): array
    {
        return [
            'version' => self::VERSION,
            'name' => $template->name,
            'shape' => $template->shape->value,
            'ring' => $template->ring instanceof Ring ? ['colour' => $template->ring->colour->hex(), 'percent' => $template->ring->percent] : null,
            'squares' => $template->squares,
            'images' => $template->images,
        ];
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws InvalidToken when a key is missing or unknown, or a value is not of its type or out of its bounds
     */
    public function fromArray(array $data): Template
    {
        $this->keys($data, self::KEYS, 'template');

        if (self::VERSION !== $data['version']) {
            throw InvalidToken::at('template.version', \sprintf('version %d is read, not %s.', self::VERSION, $this->show($data['version'])));
        }

        $name = $data['name'];
        $shape = \is_string($data['shape']) ? Shape::tryFrom($data['shape']) : null;
        $squares = $data['squares'];
        $images = $data['images'];

        if (!\is_string($name)) {
            throw InvalidToken::at('template.name', 'a text is expected.');
        }

        if (null === $shape) {
            throw InvalidToken::at('template.shape', '"circle" or "square" is expected.');
        }

        if (!\is_int($squares)) {
            throw InvalidToken::at('template.squares', 'a whole number is expected.');
        }

        if (!\is_array($images) || !array_is_list($images)) {
            throw InvalidToken::at('template.images', 'a list is expected.');
        }

        foreach ($images as $index => $image) {
            if (!\is_string($image)) {
                throw InvalidToken::at(\sprintf('template.images[%d]', $index), 'a text is expected.');
            }
        }

        /** @var list<string> $images */
        try {
            return new Template($name, $shape, $this->ring($data['ring']), $squares, $images);
        } catch (InvalidToken $invalidToken) {
            throw InvalidToken::at('template', $invalidToken->getMessage());
        }
    }

    private function ring(mixed $ring): ?Ring
    {
        if (null === $ring) {
            return null;
        }

        if (!\is_array($ring)) {
            throw InvalidToken::at('template.ring', 'an object or null is expected.');
        }

        $this->keys($ring, self::RING_KEYS, 'template.ring');

        if (!\is_string($ring['colour'])) {
            throw InvalidToken::at('template.ring.colour', 'a text is expected.');
        }

        if (!\is_int($ring['percent'])) {
            throw InvalidToken::at('template.ring.percent', 'a whole number is expected.');
        }

        try {
            return new Ring(Colour::fromHex($ring['colour']), $ring['percent']);
        } catch (InvalidToken $invalidToken) {
            throw InvalidToken::at('template.ring', $invalidToken->getMessage());
        }
    }

    /**
     * @param array<array-key, mixed> $data
     * @param list<string>            $keys
     */
    private function keys(array $data, array $keys, string $place): void
    {
        foreach ($keys as $key) {
            if (!\array_key_exists($key, $data)) {
                throw InvalidToken::at($place, \sprintf('key "%s" is missing.', $key));
            }
        }

        foreach (array_keys($data) as $key) {
            if (!\in_array($key, $keys, true)) {
                throw InvalidToken::at($place, \sprintf('key %s is not read.', InvalidToken::quote((string) $key)));
            }
        }
    }

    private function show(mixed $value): string
    {
        return \is_int($value) ? (string) $value : get_debug_type($value);
    }
}
