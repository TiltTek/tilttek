import { Controller } from '@hotwired/stimulus';

/**
 * The remote control of a table: sends the form of each button without leaving the page, as the JSON request the
 * route answers with the cue pushed, and says in the status what was sent or that it failed. Without this
 * controller, the forms are sent as they are and the page comes back saying it.
 *
 *     <section data-controller="tilttek--soundboard-bundle--remote">
 *         <p role="status" data-tilttek--soundboard-bundle--remote-target="status"></p>
 *         <form method="post" action="/soundboard/table:7/remote" data-action="submit->tilttek--soundboard-bundle--remote#press">…</form>
 *     </section>
 */
export default class extends Controller {
    static targets = ['status'];
    static values = {
        failed: { type: String, default: 'The remote control could not send it.' },
        sent: { type: Object, default: {} },
    };

    async press(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('button[type="submit"]');
        const token = form.querySelector('input[data-controller="csrf-protection"]');
        // Written on the field by the csrf-protection script of Symfony, once it drew the token.
        const tokenHeader = token?.getAttribute('data-csrf-protection-cookie-value');

        button?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', ...(tokenHeader ? { [tokenHeader]: token.value } : {}) },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const { cue } = await response.json();
            this.say(this.sentValue[cue?.action] ?? '');
        } catch {
            this.say(this.failedValue);
        } finally {
            button?.removeAttribute('aria-busy');
        }
    }

    say(text) {
        if (this.hasStatusTarget) {
            this.statusTarget.textContent = text;
        }
    }
}
