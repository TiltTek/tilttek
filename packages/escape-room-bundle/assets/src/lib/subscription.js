/**
 * A renewed subscription to a game's moves, read from the JSON the server answers: the hub's URL to listen to and how
 * many seconds it lasts; null when there is no hub to listen to, or for anything else.
 */
export function readSubscription(body) {
    if (
        body === null ||
        typeof body !== 'object' ||
        typeof body.hub !== 'string' ||
        body.hub === '' ||
        !Number.isInteger(body.renew_in) ||
        body.renew_in < 1
    ) {
        return null;
    }

    return { hub: body.hub, renewIn: body.renew_in };
}

/**
 * How many milliseconds to wait before renewing a subscription that lasts so many seconds: one second past its end,
 * when the server already names the topic of the next period; null when there is nothing to renew.
 */
export function renewalDelay(seconds) {
    return Number.isInteger(seconds) && seconds > 0 ? (seconds + 1) * 1000 : null;
}

/**
 * Listens to the hub for a Stimulus controller, and renews its subscription before it expires: `onMove` is called at
 * each move and when the connection opens, `onLost` when the server no longer names a topic for the viewer.
 */
export class Subscription {
    constructor(renewUrl, onMove, onLost) {
        this.renewUrl = renewUrl;
        this.onMove = onMove;
        this.onLost = onLost;
        this.source = null;
        this.renewal = null;
    }

    start(hub, renewIn) {
        this.listen(hub);
        this.schedule(renewIn);
    }

    stop() {
        window.clearTimeout(this.renewal);
        this.source?.close();
        this.source = null;
    }

    listen(hub) {
        this.source?.close();
        this.source = new EventSource(hub, { withCredentials: true });
        this.source.addEventListener('message', () => this.onMove());
        this.source.addEventListener('open', () => this.onMove());
    }

    schedule(seconds) {
        const delay = renewalDelay(seconds);

        if ('' === this.renewUrl || null === delay) {
            return;
        }

        this.renewal = window.setTimeout(() => this.renew(), delay);
    }

    async renew() {
        try {
            const response = await fetch(this.renewUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const subscription = response.ok ? readSubscription(await response.json()) : null;

            if (null === subscription) {
                // No longer allowed to watch, or no hub: the old topic receives nothing more anyway.
                this.stop();
                this.onLost();

                return;
            }

            this.start(subscription.hub, subscription.renewIn);
        } catch {
            this.schedule(10);
        }
    }
}
