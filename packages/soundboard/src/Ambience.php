<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A scene's background: a loop that never stops and up to 20 layers of sounds drawn at random over it, so that the
 * tavern never sounds the same twice.
 */
final readonly class Ambience
{
    public const int MAX_LAYERS = 20;

    public string $name;

    public string $loop;

    /** @var list<Layer> */
    public array $layers;

    /**
     * @param iterable<Layer> $layers
     * @param LoopSpan|null   $span   the part of the loop that repeats; null for the whole recording
     *
     * @throws InvalidSound when the name or the loop is out of its shape, or there are more than 20 layers
     */
    public function __construct(string $name, string $loop, iterable $layers = [], public Volume $loopVolume = new Volume(), public ?LoopSpan $span = null)
    {
        $this->name = Text::line($name, 'The name of an ambience', Effect::MAX_NAME);
        $this->loop = Text::line($loop, 'The loop of an ambience', Effect::MAX_SOURCE);
        $list = [];
        foreach ($layers as $layer) {
            $list[] = $layer;
        }
        if (\count($list) > self::MAX_LAYERS) {
            throw InvalidSound::because(\sprintf('An ambience has at most %d layers, not %d.', self::MAX_LAYERS, \count($list)));
        }
        $this->layers = $list;
    }
}
