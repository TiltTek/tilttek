/** How long the region stays empty, so that the same words are announced again. */
const EMPTY = 50;

/** How long the words stay before the next ones, so that a screen reader reads them. */
const HELD = 1000;

/**
 * Writes what a live region announces, one text at a time: the words said while it is empty or held are written
 * together, those said several times with how many, `Pause (3)`.
 */
export class Announcer {
    constructor(write, clock = globalThis) {
        this.write = write;
        this.clock = clock;
        this.waiting = new Map();
        this.timer = null;
    }

    say(text) {
        this.wait(text, (this.waiting.get(text) ?? 0) + 1);
    }

    /**
     * Says a state rather than an event: once, however many times it is told before it is written.
     */
    sayOnce(text) {
        this.wait(text, 1);
    }

    stop() {
        this.clock.clearTimeout(this.timer);
        this.timer = null;
        this.waiting.clear();
    }

    wait(text, times) {
        if (text === '') {
            return;
        }

        this.waiting.set(text, times);

        if (this.timer === null) {
            this.empty();
        }
    }

    empty() {
        this.write('');
        this.timer = this.clock.setTimeout(() => this.speak(), EMPTY);
    }

    speak() {
        this.write(Array.from(this.waiting, ([text, times]) => (times > 1 ? `${text} (${times})` : text)).join(', '));
        this.waiting.clear();
        this.timer = this.clock.setTimeout(() => {
            this.timer = null;

            if (this.waiting.size > 0) {
                this.empty();
            }
        }, HELD);
    }
}
