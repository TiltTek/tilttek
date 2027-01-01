import { Controller } from '@hotwired/stimulus';
import { Announcer } from './lib/announcer.js';
import { announcementOf, count, expression } from './lib/dice.js';

function canSpeak() {
    return 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
}

/**
 * The accessible dice form: shows the expression the choice makes, steps how many dice with its two buttons, and
 * announces in its live region the result the form was answered with and each roll of a dice tower on the same page —
 * the `tilttek--dice-tower-bundle--tower:drop` events. Nothing is read aloud unless the viewer ticks the box for it, and the
 * roll moves only when the viewer did not ask for reduced motion.
 *
 *     <form data-controller="tilttek--accessible-dice-bundle--dice"
 *           data-action="submit->tilttek--accessible-dice-bundle--dice#roll
 *                        reset->tilttek--accessible-dice-bundle--dice#reset
 *                        tilttek--dice-tower-bundle--tower:drop@window->tilttek--accessible-dice-bundle--dice#announce
 *                        turbo:morph@document->tilttek--accessible-dice-bundle--dice#enhance">
 *         …
 *         <div role="status" aria-live="polite" data-tilttek--accessible-dice-bundle--dice-target="live"></div>
 *     </form>
 */
export default class extends Controller {
    static targets = ['die', 'count', 'modifier', 'expression', 'speak', 'live', 'enhanced'];
    static values = {
        labels: { type: Object, default: {} },
        texts: { type: Object, default: {} },
        sentences: { type: Object, default: {} },
        delay: { type: Number, default: 100 },
    };

    initialize() {
        this.announcer = new Announcer(
            (text) => {
                if (this.hasLiveTarget) {
                    this.liveTarget.textContent = text;
                }
            },
            () => this.delayValue,
        );
        this.answered = false;
    }

    connect() {
        this.enhance();
        const answer = this.hasLiveTarget ? this.liveTarget.textContent.trim() : '';

        if ('' !== answer) {
            this.announcer.say(answer);

            // Stimulus connects the same instance again when the form is put back: its result was read already.
            if (!this.answered) {
                this.speak(answer);
            }
        }

        this.answered = true;
    }

    disconnect() {
        clearTimeout(this.resetTimer);
        this.announcer.flush();

        if (this.hasSpeakTarget && this.speakTarget.checked) {
            this.silence();
        }
    }

    /**
     * Shows what only this script makes work, where it can. A page that Turbo morphs takes back the `hidden` of the
     * server without connecting the controller again.
     */
    enhance() {
        for (const element of this.enhancedTargets) {
            // The box is of no use to a browser that has no voice.
            element.hidden = this.hasSpeakTarget && element.contains(this.speakTarget) && !canSpeak();
        }

        this.update();
    }

    update() {
        if (!this.hasExpressionTarget || !this.hasCountTarget) {
            return;
        }

        const chosen = this.dieTargets.find((die) => die.checked);
        const modifier = this.hasModifierTarget ? this.modifierTarget.value : 0;
        this.expressionTarget.textContent = expression(
            this.countTarget.value,
            chosen?.dataset.notation ?? '',
            modifier,
            this.countTarget.max,
        );
    }

    reset() {
        // The event comes before the fields change.
        this.resetTimer = setTimeout(() => this.update());
    }

    fewer() {
        this.step(-1);
    }

    more() {
        this.step(1);
    }

    step(by) {
        this.countTarget.value = String(
            count(count(this.countTarget.value, this.countTarget.max) + by, this.countTarget.max),
        );
        this.update();
    }

    roll() {
        if (!this.reducedMotion()) {
            this.element.classList.add('is-rolling');
        }
    }

    announce(event) {
        const text = announcementOf(event.detail, this.sentencesValue, this.labelsValue, this.textsValue);

        if ('' !== text) {
            this.say(text);
        }
    }

    say(text) {
        if (!this.hasLiveTarget) {
            return;
        }

        this.announcer.say(text);
        this.speak(text);
    }

    speak(text) {
        if (!this.hasSpeakTarget || !this.speakTarget.checked || !canSpeak()) {
            return;
        }

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = this.element.closest('[lang]')?.lang ?? '';
        window.speechSynthesis.speak(utterance);
    }

    hush() {
        if (!this.speakTarget.checked) {
            this.silence();
        }
    }

    silence() {
        if (canSpeak()) {
            window.speechSynthesis.cancel();
        }
    }

    reducedMotion() {
        return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    }
}
