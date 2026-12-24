/**
 * A renewed subscription to a table's signals, read from the JSON the server answers: the hub's URL to listen to and
 * how many seconds it lasts; null when there is no hub to listen to, or for anything else.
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
 * The request that renews a subscription: a POST with the token the page gave.
 */
export function renewalRequest(token) {
    return {
        method: 'POST',
        body: new URLSearchParams({ _token: token }),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    };
}

/**
 * How many milliseconds to wait before renewing a subscription that lasts so many seconds: one second past its end,
 * when the server already names the topics of the next period; null when there is nothing to renew.
 */
export function renewalDelay(seconds) {
    return Number.isInteger(seconds) && seconds > 0 ? (seconds + 1) * 1000 : null;
}

/**
 * How many milliseconds to wait before reading the feed again; null when the screen does not.
 */
export function pollDelay(seconds) {
    return Number.isInteger(seconds) && seconds > 0 ? seconds * 1000 : null;
}
