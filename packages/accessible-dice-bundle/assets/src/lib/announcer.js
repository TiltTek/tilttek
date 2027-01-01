/**
 * The queue of the announcements of a live region. Emptied first, then written: a screen reader announces the change,
 * even of the same sentence twice. The sentences that come meanwhile are written with the first, in order, and do not
 * put the writing off: a steady stream of rolls would never be announced.
 */
export class Announcer {
    #sentences = [];
    #timer = null;
    #write;
    #delay;

    /**
     * @param {(text: string) => void} write what writes the region
     * @param {() => number} delay how long the region stays empty, in milliseconds
     */
    constructor(write, delay) {
        this.#write = write;
        this.#delay = delay;
    }

    say(text) {
        this.#sentences.push(text);

        if (null === this.#timer) {
            this.#write('');
            this.#timer = setTimeout(() => this.flush(), this.#delay());
        }
    }

    /**
     * Writes now what waits, if anything does.
     */
    flush() {
        clearTimeout(this.#timer);
        this.#timer = null;

        if (this.#sentences.length > 0) {
            this.#write(this.#sentences.splice(0).join(' '));
        }
    }
}
