import { Controller } from '@hotwired/stimulus';
import { entriesUrl, entryText, entryView, isEntry, isRenewal, newer } from './lib/entries.js';

const FIRST_RETRY = 1000;
const LAST_RETRY = 30_000;
const REFUSALS = [401, 403];

/**
 * A table's tower on the page: subscribes to the table's topic on the hub, adds each new entry once and in order, and
 * reads from the log, page after page, what was missed — before the subscription opened, or while it was lost —,
 * holding the live entries back until then, so that none goes past a missed one. A read that fails is tried again, the
 * status saying the connection lost until one succeeds. Each read gives the address of the current topic: when it is
 * not the one subscribed to, the topic was renewed, and the tower subscribes again there; a viewer who lost access to
 * the table is refused it and stays offline. Each new entry is dispatched as
 * `tilttek--dice-tower-bundle--tower:drop`, with the entry, its view and its sentence, for an accessible dice
 * interface or any other listener of the page.
 *
 *     <section data-controller="tilttek--dice-tower-bundle--tower"
 *              data-tilttek--dice-tower-bundle--tower-hub-value="https://hub.example/.well-known/mercure?match=…"
 *              data-tilttek--dice-tower-bundle--tower-entries-url-value="/dice-tower/table:7/entries"
 *              data-tilttek--dice-tower-bundle--tower-last-value="41">
 *         <ol data-tilttek--dice-tower-bundle--tower-target="entries"></ol>
 *         <p data-tilttek--dice-tower-bundle--tower-target="empty" hidden></p>
 *         <p data-tilttek--dice-tower-bundle--tower-target="status" role="status"></p>
 *     </section>
 */
export default class extends Controller {
    static targets = ['entries', 'empty', 'status'];
    static values = {
        hub: String,
        entriesUrl: String,
        last: { type: Number, default: 0 },
        faces: { type: Object, default: {} },
        names: { type: Object, default: {} },
        dropped: { type: String, default: 'not counted' },
        offline: { type: String, default: '' },
        limit: { type: Number, default: 200 },
    };

    connect() {
        this.held = null;
        this.retryDelay = FIRST_RETRY;
        this.listen();
    }

    disconnect() {
        this.stopReading();
        this.close();
    }

    listen() {
        if ('' === this.hubValue || 'undefined' === typeof EventSource) {
            return;
        }

        this.source = new EventSource(this.hubValue, { withCredentials: true });
        this.source.addEventListener('open', () => this.catchUp());
        this.source.addEventListener('error', () => this.say(this.offlineValue));
        this.source.addEventListener('message', (event) => this.receive(event.data));
    }

    close() {
        this.source?.close();
        this.source = null;
    }

    receive(data) {
        let entry;

        try {
            entry = JSON.parse(data);
        } catch {
            return;
        }

        if (isRenewal(entry)) {
            this.close();
            this.catchUp();

            return;
        }

        if (null !== this.held) {
            this.held.push(entry);

            return;
        }

        this.add([entry]);
    }

    /**
     * Reads what was missed, in place of a read still going on, whose address may be the one of a former topic.
     */
    async catchUp() {
        this.stopReading();

        if ('' === this.entriesUrlValue) {
            this.sayConnection();

            return;
        }

        const reading = new AbortController();
        this.reading = reading;
        this.held ??= [];
        let hub;

        try {
            hub = await this.readMissed(reading.signal);
        } catch (error) {
            if (!reading.signal.aborted) {
                this.failed(error);
            }

            return;
        }

        const held = this.held;
        this.held = null;
        this.retryDelay = FIRST_RETRY;

        if (null !== hub && (null === this.source || hub !== this.hubValue)) {
            // The log is read again once this subscription opens, with the entries held from the former topic.
            this.close();
            this.hubValue = hub;
            this.listen();

            return;
        }

        this.add(held);
        this.sayConnection();
    }

    /**
     * Adds the entries after the last one, page after page, and gives the address of the current topic.
     */
    async readMissed(signal) {
        for (;;) {
            const response = await fetch(entriesUrl(this.entriesUrlValue, this.lastValue), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal,
            });

            if (!response.ok) {
                throw new Error('The missed entries cannot be read.', { cause: response.status });
            }

            const { entries, more, hub } = await response.json();
            signal.throwIfAborted();
            const last = this.lastValue;
            this.add(entries);

            if (true !== more || last === this.lastValue) {
                return 'string' === typeof hub && '' !== hub ? hub : null;
            }
        }
    }

    failed(error) {
        if (REFUSALS.includes(error.cause)) {
            this.close();
        } else {
            this.retry = setTimeout(() => this.catchUp(), this.retryDelay);
            this.retryDelay = Math.min(2 * this.retryDelay, LAST_RETRY);
        }

        this.say(this.offlineValue);
    }

    stopReading() {
        this.reading?.abort();
        clearTimeout(this.retry);
    }

    add(entries) {
        for (const entry of newer(entries.filter(isEntry), this.lastValue)) {
            const view = entryView(entry, this.facesValue, this.namesValue);
            this.lastValue = entry.position;
            this.entriesTarget.append(this.item(view));
            this.dispatch('drop', { detail: { entry, view, text: entryText(view, this.droppedValue) } });
        }

        while (this.entriesTarget.children.length > this.limitValue) {
            this.entriesTarget.firstElementChild.remove();
        }

        if (this.hasEmptyTarget && this.entriesTarget.children.length > 0) {
            this.emptyTarget.hidden = true;
        }
    }

    item(view) {
        const item = document.createElement('li');
        item.className = 'tilttek-dice-tower__entry';
        item.dataset.position = String(view.position);

        if (null !== view.name) {
            const roller = document.createElement('span');
            roller.className = 'tilttek-dice-tower__roller';
            roller.textContent = view.name;
            item.append(roller, ' ');
        }

        for (const result of view.results) {
            const part = document.createElement('span');
            part.className = 'tilttek-dice-tower__result';
            const code = document.createElement('code');
            code.textContent = result.expression;
            part.append(code);

            if (null !== result.total || null !== result.text) {
                const output = document.createElement('output');
                output.textContent = String(null !== result.total ? result.total : result.text);
                part.append(null !== result.total ? ' = ' : ' : ', output);
            }

            if (result.dice.length > 0) {
                const dice = document.createElement('span');
                dice.className = 'tilttek-dice-tower__dice';
                result.dice.forEach((die, index) => {
                    const face = document.createElement('span');
                    face.className = die.kept ? 'tilttek-dice-tower__die' : 'tilttek-dice-tower__die is-dropped';
                    face.textContent = die.kept ? die.label : `${die.label} (${this.droppedValue})`;
                    dice.append(...(0 === index ? [] : [', ']), face);
                });
                part.append(' ', dice);
            }

            item.append(part);
        }

        return item;
    }

    sayConnection() {
        this.say(this.source?.readyState === EventSource.OPEN ? '' : this.offlineValue);
    }

    say(text) {
        if (this.hasStatusTarget) {
            this.statusTarget.textContent = text;
        }
    }
}
