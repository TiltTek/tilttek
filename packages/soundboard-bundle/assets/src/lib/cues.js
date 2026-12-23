/**
 * What the player does with the cues and the volumes, apart from the page: their shape, the levels heard and the
 * gaps between the plays of a layer.
 */

export const CHANNELS = ['master', 'music', 'ambience', 'effects'];

const ACTIONS = ['effect', 'ambience', 'playlist', 'track', 'stop'];

/**
 * Whether a message of the hub has the shape of a cue the remote control pushes.
 */
export function isCue(cue) {
    return (
        null !== cue &&
        'object' === typeof cue &&
        ACTIONS.includes(cue.action) &&
        (null === cue.channel || CHANNELS.includes(cue.channel)) &&
        'master' !== cue.channel
    );
}

/**
 * A whole percent from 0 to 100; 100 for anything that is not a number.
 */
export function percent(value) {
    const number = Number(value);

    return Number.isFinite(number) ? Math.min(100, Math.max(0, Math.round(number))) : 100;
}

/**
 * The listener's volumes, read from what their browser kept: every channel at 100 unless kept otherwise.
 */
export function readMixer(stored) {
    let kept = {};

    try {
        kept = JSON.parse(stored ?? '{}') ?? {};
    } catch {
        kept = {};
    }

    return Object.fromEntries(CHANNELS.map((channel) => [channel, percent(kept[channel])]));
}

/**
 * What the listener hears of a sound played at a volume on a channel, from 0 to 1: the sound through the channel,
 * then through the master, as the library's Mixer.
 */
export function gain(mixer, channel, volume) {
    return (percent(volume) / 100) * (percent(mixer[channel]) / 100) * (percent(mixer.master) / 100);
}

/**
 * The wait before the next play of a layer, in milliseconds: a whole number of seconds drawn between its bounds.
 */
export function gapMilliseconds(minGap, maxGap, random = Math.random) {
    const low = Math.max(1, Math.floor(minGap));
    const high = Math.max(low, Math.floor(maxGap));

    return (low + Math.floor(random() * (high - low + 1))) * 1000;
}

/**
 * The words that announce a cue: its name, the name of its first track, or the placeholder of a hidden sound.
 */
export function cueLabel(cue, hidden) {
    if ('stop' === cue.action) {
        return null;
    }

    const first = Array.isArray(cue.steps) ? cue.steps.flat()[0] : undefined;
    const name = 'track' === cue.action ? first?.name : cue.name;

    return 'string' === typeof name && '' !== name ? name : hidden;
}
