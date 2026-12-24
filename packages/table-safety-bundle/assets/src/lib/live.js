import { pollDelay, readSubscription, renewalDelay, renewalRequest } from './subscription.js';

/**
 * The live signals of a screen, from `start()` to `stop()`: listens to the hub, renews the subscription, and reads the
 * feed when the connection opens and, on the game master's screen, every `pollIn` seconds. Once stopped it does
 * nothing more, whatever answer was on its way.
 *
 * `receive` is given each signal, some of them more than once; `offline` is called when the live updates stop.
 */
export class LiveSignals {
    constructor(
        { feedUrl, last = '', pollIn = 0, renewUrl = '', renewToken = '', receive, offline },
        browser = globalThis,
    ) {
        this.feedUrl = feedUrl;
        this.last = last;
        this.pollIn = pollIn;
        this.renewUrl = renewUrl;
        this.renewToken = renewToken;
        this.receive = receive;
        this.offline = offline;
        this.browser = browser;
        this.stopping = new AbortController();
        this.source = null;
    }

    start(hub, renewIn) {
        this.listen(hub);
        this.scheduleRenewal(renewIn);
        this.schedulePoll();
    }

    stop() {
        this.stopping.abort();
        this.browser.clearTimeout(this.renewal);
        this.close();
    }

    get stopped() {
        return this.stopping.signal.aborted;
    }

    close() {
        this.browser.clearTimeout(this.poll);
        this.source?.close();
        this.source = null;
    }

    listen(hub) {
        this.source?.close();
        this.source = new this.browser.EventSource(hub, { withCredentials: true });
        this.source.addEventListener('open', () => this.catchUp());
        this.source.addEventListener('error', () => this.offline());
        this.source.addEventListener('message', (event) => {
            try {
                this.receive(JSON.parse(event.data));
            } catch {
                // A message that is not a signal is left out.
            }
        });
    }

    scheduleRenewal(seconds) {
        const delay = renewalDelay(seconds);

        if (this.renewUrl !== '' && delay !== null) {
            this.renewal = this.browser.setTimeout(() => this.renew(), delay);
        }
    }

    schedulePoll() {
        const delay = pollDelay(this.pollIn);

        if (delay === null) {
            return;
        }

        this.poll = this.browser.setTimeout(async () => {
            // The hub already says when the connection is lost: a reading that fails is only tried again.
            await this.catchUp(() => {});

            if (!this.stopped && this.source !== null) {
                this.schedulePoll();
            }
        }, delay);
    }

    async renew() {
        try {
            const response = await this.browser.fetch(this.renewUrl, {
                ...renewalRequest(this.renewToken),
                signal: this.stopping.signal,
            });
            const subscription = response.ok ? readSubscription(await response.json()) : null;

            if (this.stopped) {
                return;
            }

            if (subscription === null) {
                // No longer at the table, or no hub: the old topics receive nothing more anyway.
                this.close();
                this.offline();

                return;
            }

            this.listen(subscription.hub);
            this.scheduleRenewal(subscription.renewIn);
        } catch {
            if (!this.stopped) {
                this.offline();
                this.scheduleRenewal(10);
            }
        }
    }

    /**
     * Reads the signals raised since the last reading. A signal the hub pushed does not move that moment: one it missed
     * may have been raised before.
     */
    async catchUp(failed = this.offline) {
        if (this.feedUrl === '') {
            return;
        }

        const url = new URL(this.feedUrl, this.browser.location?.href);

        if (this.last !== '') {
            url.searchParams.set('after', this.last);
        }

        try {
            const response = await this.browser.fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: this.stopping.signal,
            });

            if (!response.ok) {
                return;
            }

            const { signals } = await response.json();

            if (this.stopped || !Array.isArray(signals)) {
                return;
            }

            for (const signal of signals) {
                this.receive(signal);
            }

            this.last = signals.at(-1)?.raised_at ?? this.last;
        } catch {
            if (!this.stopped) {
                failed();
            }
        }
    }
}
