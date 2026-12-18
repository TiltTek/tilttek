<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Exception\PlayRefused;

/**
 * The short sounds of a session, each under the limits of the board, and who may play them. Immutable: every change
 * gives a new board.
 */
final readonly class Board
{
    public const int MAX_EFFECTS = 100;

    /** @var array<string, Effect> */
    private array $effects;

    /**
     * @param iterable<Effect> $effects
     *
     * @throws InvalidSound when a sound is over the limits, two sounds share a key or there are more than 100
     */
    public function __construct(
        public PlayPolicy $policy,
        public EffectLimits $limits = new EffectLimits(),
        iterable $effects = [],
    ) {
        $byKey = [];
        foreach ($effects as $effect) {
            $limits->check($effect);
            if (isset($byKey[$effect->key])) {
                throw InvalidSound::because(\sprintf('A board holds the sound %s once.', InvalidSound::quote($effect->key)));
            }
            $byKey[$effect->key] = $effect;
        }
        if (\count($byKey) > self::MAX_EFFECTS) {
            throw InvalidSound::because(\sprintf('A board holds at most %d sounds, not %d.', self::MAX_EFFECTS, \count($byKey)));
        }
        $this->effects = $byKey;
    }

    /**
     * @throws InvalidSound when the sound is over the limits or the board is full; a sound of the same key is replaced
     */
    public function with(Effect $effect): self
    {
        $effects = $this->effects;
        $effects[$effect->key] = $effect;

        return new self($this->policy, $this->limits, $effects);
    }

    public function without(string $key): self
    {
        $effects = $this->effects;
        unset($effects[$key]);

        return new self($this->policy, $this->limits, $effects);
    }

    public function withPolicy(PlayPolicy $policy): self
    {
        return new self($policy, $this->limits, $this->effects);
    }

    /**
     * @return list<Effect> in the order they joined the board
     */
    public function effects(): array
    {
        return array_values($this->effects);
    }

    /**
     * The sound a player asks for, once the board lets them play it.
     *
     * @throws PlayRefused  when the policy does not allow the player
     * @throws InvalidSound when the board holds no sound of that key
     */
    public function play(string $key, string $player): Effect
    {
        if (!$this->policy->allows($player)) {
            throw PlayRefused::for($player, $key);
        }

        return $this->effects[$key] ?? throw InvalidSound::because(\sprintf('The board holds no sound %s.', InvalidSound::quote($key)));
    }
}
