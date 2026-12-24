import { Controller } from '@hotwired/stimulus';
import { Announcer } from './lib/announcer.js';
import { LiveSignals } from './lib/live.js';

/**
 * A table's signals on the page. The forms of the signal buttons on the page, marked `data-tilttek-table-safety-signal`,
 * are sent in the background, so that raising a signal neither reloads the page nor loses its place; without this
 * controller they still work as plain forms. Each
 * new signal — raised here, pushed by the hub, or read from the feed after the connection came back — is added once
 * to the list and announced in the live region, by its kind and never by who raised it. A signal marked as seen is
 * updated in place. The subscription to the hub names the topics of one period and expires with it: past its end, the
 * controller asks the server for the next one, which checks the viewer's role again, then listens to the new topics and
 * reads what it missed from the feed. The game master's screen also reads the feed at an interval, since another screen
 * of the same browser may take the discreet signals away from it.
 *
 *     <section data-controller="tilttek--table-safety--signals"
 *              data-tilttek--table-safety--signals-hub-value="https://hub.example/.well-known/mercure?match=…"
 *              data-tilttek--table-safety--signals-feed-url-value="/table-safety/table:7/signals"
 *              data-tilttek--table-safety--signals-last-value="2026-11-12T20:00:00+00:00"
 *              data-tilttek--table-safety--signals-renew-url-value="/table-safety/table:7/subscription"
 *              data-tilttek--table-safety--signals-renew-in-value="300"
 *              data-tilttek--table-safety--signals-poll-in-value="0"
 *              data-tilttek--table-safety--signals-kinds-value='{"x-card": "X-card"}'>
 *         <ol data-tilttek--table-safety--signals-target="list"></ol>
 *         <p data-tilttek--table-safety--signals-target="empty" hidden></p>
 *         <p role="status" aria-live="polite" data-tilttek--table-safety--signals-target="status"></p>
 *     </section>
 */
export default class extends Controller {
    static targets = ['list', 'empty', 'status'];
    static values = {
        hub: String,
        feedUrl: String,
        last: String,
        renewUrl: { type: String, default: '' },
        renewToken: { type: String, default: '' },
        renewIn: { type: Number, default: 0 },
        pollIn: { type: Number, default: 0 },
        kinds: { type: Object, default: {} },
        seen: { type: String, default: 'seen' },
        discreet: { type: String, default: '' },
        sent: { type: String, default: '' },
        offline: { type: String, default: '' },
        limit: { type: Number, default: 100 },
    };

    connect() {
        this.announcer = new Announcer((text) => {
            if (this.hasStatusTarget) {
                this.statusTarget.textContent = text;
            }
        });
        this.known = new Set(Array.from(this.listTarget.querySelectorAll('li[data-id]'), (item) => item.dataset.id));
        this.forms = Array.from(document.querySelectorAll('form[data-tilttek-table-safety-signal]'));
        this.onSubmit = (event) => this.raise(event);
        for (const form of this.forms) {
            form.addEventListener('submit', this.onSubmit);
        }

        if ('' === this.hubValue || 'undefined' === typeof EventSource) {
            return;
        }

        this.live = new LiveSignals({
            feedUrl: this.feedUrlValue,
            last: this.lastValue,
            pollIn: this.pollInValue,
            renewUrl: this.renewUrlValue,
            renewToken: this.renewTokenValue,
            receive: (signal) => this.add(signal),
            offline: () => this.announcer.sayOnce(this.offlineValue),
        });
        this.live.start(this.hubValue, this.renewInValue);
    }

    disconnect() {
        for (const form of this.forms ?? []) {
            form.removeEventListener('submit', this.onSubmit);
        }
        this.live?.stop();
        this.live = null;
        this.announcer?.stop();
    }

    async raise(event) {
        event.preventDefault();
        const form = event.currentTarget;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                form.submit();

                return;
            }

            const body = await response.json();

            if (!this.element.isConnected) {
                return;
            }

            this.add(body.signal);
            this.announcer.say(this.sentValue);
        } catch {
            form.submit();
        }
    }

    add(signal) {
        if (
            null === signal ||
            'object' !== typeof signal ||
            'string' !== typeof signal.id ||
            'string' !== typeof signal.kind
        ) {
            return;
        }

        const label = this.kindsValue[signal.kind] ?? signal.kind;

        if (this.known.has(signal.id)) {
            const item = this.listTarget.querySelector(`li[data-id="${CSS.escape(signal.id)}"]`);

            if (item && signal.acknowledged_at && !item.classList.contains('is-seen')) {
                item.classList.add('is-seen');
                item.querySelector('form')?.remove();
                item.append(' ', this.seenValue);
            }

            return;
        }

        this.known.add(signal.id);
        this.listTarget.append(this.item(signal, label));
        this.announcer.say(label);

        while (this.listTarget.children.length > this.limitValue) {
            this.listTarget.firstElementChild.remove();
        }

        if (this.hasEmptyTarget) {
            this.emptyTarget.hidden = true;
        }
    }

    item(signal, label) {
        const item = document.createElement('li');
        item.dataset.id = signal.id;
        const time = document.createElement('time');
        time.dateTime = signal.raised_at ?? '';
        time.textContent = signal.raised_at
            ? new Date(signal.raised_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
            : '';
        const kind = document.createElement('strong');
        kind.textContent = label;
        item.append(time, ' ', kind);

        if (signal.audience === 'game-master' && this.discreetValue !== '') {
            const discreet = document.createElement('span');
            discreet.textContent = this.discreetValue;
            item.append(' ', discreet);
        }

        if (signal.acknowledged_at) {
            item.classList.add('is-seen');
            item.append(' ', this.seenValue);
        }

        return item;
    }
}
