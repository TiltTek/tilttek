<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

/**
 * The volumes one listener chose: a master and one per channel, applied on their side only, so that each player hears
 * the table at their own level. Immutable.
 */
final readonly class Mixer
{
    public function __construct(
        public Volume $master = new Volume(),
        public Volume $music = new Volume(),
        public Volume $ambience = new Volume(),
        public Volume $effects = new Volume(),
    ) {
    }

    public function withMaster(Volume $master): self
    {
        return new self($master, $this->music, $this->ambience, $this->effects);
    }

    public function withChannel(Channel $channel, Volume $volume): self
    {
        return new self(
            $this->master,
            Channel::Music === $channel ? $volume : $this->music,
            Channel::Ambience === $channel ? $volume : $this->ambience,
            Channel::Effects === $channel ? $volume : $this->effects,
        );
    }

    public function channel(Channel $channel): Volume
    {
        return match ($channel) {
            Channel::Music => $this->music,
            Channel::Ambience => $this->ambience,
            Channel::Effects => $this->effects,
        };
    }

    /**
     * What the listener hears of a sound played at $volume on $channel: the sound through the channel, then the master.
     */
    public function level(Channel $channel, Volume $volume): Volume
    {
        return $volume->through($this->channel($channel))->through($this->master);
    }
}
