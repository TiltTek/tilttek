import { Controller } from '@hotwired/stimulus';
import { CHANNELS, cueLabel, gain, gapMilliseconds, isCue, percent, readMixer } from './lib/cues.js';

const FADE_STEP = 50;
const FIRST_RETRY = 1000;
const LAST_RETRY = 30_000;

/**
 * The player of a table: once the listener joins — browsers play nothing before a gesture —, subscribes to the
 * table's topic on the hub and plays each cue: a short sound, an ambience whose layers come back after a random gap,
 * the steps of a playlist one after the other with their fades, or silence. The volumes are the listener's, kept by
 * their browser only, and apply at once to what is playing. Each cue is announced in the status, a hidden sound by
 * its placeholder, and so is a sound the browser blocked or could not read. Each connection is
 * preceded by a new authorization from the server, as the one of the page expires during a long game; a listener the
 * server or the hub refuses is given the button back.
 *
 *     <section data-controller="tilttek--soundboard-bundle--player"
 *              data-tilttek--soundboard-bundle--player-hub-value="https://hub.example/.well-known/mercure?match=…"
 *              data-tilttek--soundboard-bundle--player-renew-url-value="/soundboard/table:7/subscription"
 *              data-tilttek--soundboard-bundle--player-table-value="table:7">
 *         <button data-tilttek--soundboard-bundle--player-target="join" hidden>…</button>
 *         <input type="range" data-channel="music" data-tilttek--soundboard-bundle--player-target="volume">
 *         <p role="status" data-tilttek--soundboard-bundle--player-target="status"></p>
 *     </section>
 */
export default class extends Controller {
    static targets = ['join', 'script', 'volume', 'status'];
    static values = {
        hub: String,
        renewUrl: String,
        table: String,
        hidden: { type: String, default: 'A hidden sound' },
        joined: { type: String, default: '' },
        offline: { type: String, default: '' },
        refused: { type: String, default: '' },
        blocked: { type: String, default: '' },
        failed: { type: String, default: '' },
        silence: { type: String, default: '' },
    };

    connect() {
        this.mixer = readMixer(this.storage()?.getItem(this.storageKey()));
        this.sounds = new Map();
        this.timers = new Set();
        this.generations = { music: 0, ambience: 0 };
        this.retryDelay = FIRST_RETRY;

        for (const input of this.volumeTargets) {
            input.value = String(this.mixer[input.dataset.channel] ?? 100);
        }
        for (const notice of this.scriptTargets) {
            notice.hidden = true;
        }
        this.offerToJoin(true);
    }

    disconnect() {
        this.leave();
        this.silence(null, true);
    }

    join() {
        this.offerToJoin(false);

        if ('' === this.hubValue || 'undefined' === typeof EventSource) {
            this.say(this.offlineValue);
            return;
        }

        this.leave();
        this.subscribe();
    }

    async subscribe() {
        const attempt = {};
        let hub;

        this.attempt = attempt;

        try {
            hub = await this.authorize();
        } catch {
            hub = undefined;
        }

        if (attempt !== this.attempt) {
            return;
        }

        if (undefined === hub) {
            this.retryLater();
        } else if (null === hub) {
            this.refuse();
        } else {
            this.listen(hub);
        }
    }

    /**
     * @returns {Promise<string|null>} the address to listen to, or null when the server refuses the listener
     * @throws when the server cannot answer for now
     */
    async authorize() {
        if ('' === this.renewUrlValue) {
            return this.hubValue;
        }

        const response = await fetch(this.renewUrlValue, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        if (response.status >= 500) {
            throw new Error('The server cannot renew the subscription for now.');
        }

        // A session that ended may be answered by the page of the login, which is not JSON.
        const body = response.ok ? await response.json().catch(() => null) : null;

        return 'string' === typeof body?.hub ? body.hub : null;
    }

    listen(hub) {
        const source = new EventSource(hub, { withCredentials: true });

        this.source = source;
        source.addEventListener('open', () => {
            this.retryDelay = FIRST_RETRY;
            this.say(this.joinedValue);
        });
        source.addEventListener('message', (event) => this.receive(event.data));
        source.addEventListener('error', () => {
            const isRefused = EventSource.CLOSED === source.readyState;

            this.leave();

            if (isRefused) {
                this.refuse();
            } else {
                // A source of its own sends no Last-Event-ID: the hub does not replay at once the sounds missed meanwhile.
                this.retryLater();
            }
        });
    }

    refuse() {
        this.say(this.refusedValue);
        this.offerToJoin(true);
    }

    retryLater() {
        this.say(this.offlineValue);
        this.retry = setTimeout(() => this.subscribe(), this.retryDelay);
        this.retryDelay = Math.min(LAST_RETRY, this.retryDelay * 2);
    }

    leave() {
        this.attempt = null;
        clearTimeout(this.retry);
        this.source?.close();
        this.source = null;
    }

    offerToJoin(isOffered) {
        if (this.hasJoinTarget) {
            this.joinTarget.hidden = !isOffered;
        }
    }

    mix(event) {
        const input = event.target;

        if (!CHANNELS.includes(input.dataset.channel)) {
            return;
        }

        this.mixer = { ...this.mixer, [input.dataset.channel]: percent(input.value) };

        for (const audio of this.sounds.keys()) {
            this.applyVolume(audio);
        }

        try {
            this.storage()?.setItem(this.storageKey(), JSON.stringify(this.mixer));
        } catch {
            // A full or forbidden storage keeps the volumes for this page only.
        }
    }

    receive(data) {
        let cue;

        try {
            cue = JSON.parse(data);
        } catch {
            return;
        }

        if (!isCue(cue)) {
            return;
        }

        switch (cue.action) {
            case 'effect':
                this.play('effects', cue.sound);
                break;
            case 'ambience':
                this.ambience(cue);
                break;
            case 'playlist':
                this.silence('music');
                this.steps(cue.steps ?? [], 0, this.generations.music);
                break;
            case 'track':
                this.steps(cue.steps ?? [], 0, this.generations.music);
                break;
            default:
                this.silence(cue.channel);
                this.say(this.silenceValue);
                return;
        }

        this.say(cueLabel(cue, this.hiddenValue));
    }

    ambience(cue) {
        this.silence('ambience');
        const generation = this.generations.ambience;

        this.play('ambience', { ...cue.loop, loop: true });

        for (const layer of cue.layers ?? []) {
            const next = () => {
                const timer = setTimeout(
                    () => {
                        this.timers.delete(timer);

                        if (generation === this.generations.ambience) {
                            this.play('ambience', layer);
                            next();
                        }
                    },
                    gapMilliseconds(layer.min_gap, layer.max_gap),
                );
                this.timers.add(timer);
            };
            next();
        }
    }

    steps(steps, index, generation) {
        if (index >= steps.length || generation !== this.generations.music) {
            return;
        }

        let left = steps[index].length;

        for (const track of steps[index]) {
            this.play('music', track, () => {
                left -= 1;

                if (0 === left) {
                    this.steps(steps, index + 1, generation);
                }
            });
        }
    }

    /**
     * @param {() => void} ended called once, when the sound ended or could not be read; never when it was silenced, nor
     *                           when the browser blocked it, as it would block the next one
     */
    async play(channel, sound, ended = () => {}) {
        const audio = new Audio();

        this.sounds.set(audio, {
            channel,
            volume: percent(sound?.volume),
            fadeOut: Math.max(0, Number(sound?.fade_out) || 0),
            factor: sound?.fade_in > 0 ? 0 : 1,
            isSilenced: false,
            fading: null,
        });
        this.applyVolume(audio);
        audio.loop = true === sound?.loop;

        const finish = (isFailed) => {
            if (this.sounds.get(audio)?.isSilenced ?? true) {
                return;
            }

            this.forget(audio);

            if (isFailed) {
                this.say(this.failedValue);
            }
            ended();
        };

        audio.addEventListener('ended', () => finish(false));
        audio.addEventListener('error', () => finish(true));

        if (sound?.fade_in > 0) {
            this.fade(audio, 1, sound.fade_in);
        }

        try {
            if ('string' !== typeof sound?.url) {
                await Promise.reject(new TypeError('A sound without an address.'));
            }

            audio.src = sound.url;
            await audio.play();
        } catch (error) {
            if ('NotAllowedError' !== error?.name) {
                finish(true);
            } else if (this.sounds.has(audio)) {
                this.forget(audio);
                this.say(this.blockedValue);
            }
        }
    }

    /**
     * Fades out and stops what plays on a channel, or on all of them when null; the layers still to come of an
     * ambience stop with the ambience, the steps still to come of a playlist with the music.
     */
    silence(channel, immediately = false) {
        for (const name of Object.keys(this.generations)) {
            if (null === channel || name === channel) {
                this.generations[name] += 1;
            }
        }
        if (null === channel || 'ambience' === channel) {
            for (const timer of this.timers) {
                clearTimeout(timer);
            }
            this.timers.clear();
        }

        for (const [audio, state] of this.sounds) {
            if ((null !== channel && state.channel !== channel) || (state.isSilenced && !immediately)) {
                continue;
            }

            state.isSilenced = true;
            this.fade(audio, 0, immediately ? 0 : state.fadeOut, () => {
                audio.pause();
                this.forget(audio);
            });
        }
    }

    /**
     * Moves the sound's own factor, apart from the listener's volumes, so that these apply at each step of the fade.
     */
    fade(audio, to, milliseconds, done = () => {}) {
        const state = this.sounds.get(audio);

        clearInterval(state.fading);

        if (milliseconds <= 0) {
            state.factor = to;
            this.applyVolume(audio);
            done();
            return;
        }

        const from = state.factor;
        const steps = Math.max(1, Math.round(milliseconds / FADE_STEP));
        let step = 0;

        state.fading = setInterval(() => {
            step += 1;
            state.factor = from + ((to - from) * step) / steps;
            this.applyVolume(audio);

            if (step >= steps) {
                clearInterval(state.fading);
                done();
            }
        }, FADE_STEP);
    }

    applyVolume(audio) {
        const { channel, factor, volume } = this.sounds.get(audio);

        audio.volume = Math.min(1, Math.max(0, factor * gain(this.mixer, channel, volume)));
    }

    forget(audio) {
        clearInterval(this.sounds.get(audio)?.fading);
        this.sounds.delete(audio);
    }

    say(text) {
        if (this.hasStatusTarget && null !== text) {
            this.statusTarget.textContent = text;
        }
    }

    storage() {
        try {
            return window.localStorage;
        } catch {
            return null;
        }
    }

    storageKey() {
        return `tilttek-soundboard:${this.tableValue}`;
    }
}
