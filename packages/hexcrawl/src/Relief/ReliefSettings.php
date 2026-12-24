<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * Everything that gives a map its relief: the seed, the size, the layout of its rows, the base altitude and the
 * octaves. Kept with the campaign map, they let another game master draw the same relief again, or change one octave
 * and keep the rest.
 */
final readonly class ReliefSettings
{
    /**
     * @param string       $seed    1 to {@see Limits::SEED_BYTES} bytes of UTF-8
     * @param list<Octave> $octaves
     *
     * @throws InvalidMap when a value is out of its bounds
     */
    public function __construct(
        public string $seed,
        public int $columns,
        public int $rows,
        public OffsetLayout $layout,
        public array $octaves,
        public int $baseAltitude = 0,
    ) {
        // A seed JSON cannot write would lose the settings kept with the map.
        if ('' === $seed || \strlen($seed) > Limits::SEED_BYTES || 1 !== preg_match('//u', $seed)) {
            throw InvalidMap::because(\sprintf('A seed is 1 to %d bytes of valid UTF-8.', Limits::SEED_BYTES));
        }

        Limits::check($columns, 1, Limits::MAP_SIDE, 'The columns of a map');
        Limits::check($rows, 1, Limits::MAP_SIDE, 'The rows of a map');
        Limits::check(\count($octaves), 1, Limits::OCTAVES, 'The octaves of a relief');
        Limits::check($baseAltitude, -Limits::BASE_ALTITUDE, Limits::BASE_ALTITUDE, 'The base altitude');
    }

    /**
     * Wide plains and long ranges: most of the height in one long wave, a little detail on top.
     */
    public static function broadRegions(string $seed, int $columns, int $rows, OffsetLayout $layout): self
    {
        return new self($seed, $columns, $rows, $layout, [new Octave(32, 600), new Octave(8, 120)]);
    }

    /**
     * Broken country: the height spread over short waves, so that ridges and valleys follow each other closely.
     */
    public static function rugged(string $seed, int $columns, int $rows, OffsetLayout $layout): self
    {
        return new self($seed, $columns, $rows, $layout, [new Octave(16, 300), new Octave(4, 250), new Octave(2, 120)]);
    }

    /**
     * The same settings with one octave replaced, counted from zero.
     *
     * @throws InvalidMap when there is no octave at that index
     */
    public function withOctave(int $index, Octave $octave): self
    {
        if (!\array_key_exists($index, $this->octaves)) {
            throw InvalidMap::because(\sprintf('The relief has no octave %d.', $index));
        }

        $octaves = $this->octaves;
        array_splice($octaves, $index, 1, [$octave]);

        return new self($this->seed, $this->columns, $this->rows, $this->layout, $octaves, $this->baseAltitude);
    }

    /**
     * @return array{seed: string, columns: int, rows: int, layout: string, baseAltitude: int, octaves: list<array{wavelength: int, amplitude: int}>}
     */
    public function toArray(): array
    {
        return [
            'seed' => $this->seed,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'layout' => $this->layout->value,
            'baseAltitude' => $this->baseAltitude,
            'octaves' => array_map(
                static fn (Octave $octave): array => ['wavelength' => $octave->wavelength, 'amplitude' => $octave->amplitude],
                $this->octaves,
            ),
        ];
    }

    /**
     * @param array<array-key, mixed> $data the array of {@see toArray()}
     *
     * @throws InvalidMap when a key is missing, of the wrong type or out of its bounds
     */
    public static function fromArray(array $data): self
    {
        $seed = $data['seed'] ?? null;
        $columns = $data['columns'] ?? null;
        $rows = $data['rows'] ?? null;
        $layout = \is_string($data['layout'] ?? null) ? OffsetLayout::tryFrom($data['layout']) : null;
        $baseAltitude = $data['baseAltitude'] ?? null;
        $octaves = $data['octaves'] ?? null;
        if (!\is_string($seed) || !\is_int($columns) || !\is_int($rows) || null === $layout || !\is_int($baseAltitude) || !\is_array($octaves) || !array_is_list($octaves)) {
            throw InvalidMap::because('Relief settings are written as {"seed", "columns", "rows", "layout", "baseAltitude", "octaves"}.');
        }

        return new self($seed, $columns, $rows, $layout, array_map(self::octaveFromArray(...), $octaves), $baseAltitude);
    }

    private static function octaveFromArray(mixed $data): Octave
    {
        $wavelength = \is_array($data) ? $data['wavelength'] ?? null : null;
        $amplitude = \is_array($data) ? $data['amplitude'] ?? null : null;
        if (!\is_int($wavelength) || !\is_int($amplitude)) {
            throw InvalidMap::because('An octave is written as {"wavelength": int, "amplitude": int}.');
        }

        return new Octave($wavelength, $amplitude);
    }
}
