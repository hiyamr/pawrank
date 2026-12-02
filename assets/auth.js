// Extras for the sign-in and registration forms. The forms work without this file,
// and the server checks everything again.
(() => {
    // An eye button on every password box that shows or hides what was typed.
    document.querySelectorAll('.field input[type="password"]').forEach(input => {
        // Moving a box in the page drops its focus, so note it and give it back afterwards
        // (after a failed submit the server asks for focus on the first box to fix).
        const wantsFocus = document.activeElement === input || input.autofocus;
        const wrap = document.createElement('div');
        wrap.className = 'peek';
        input.replaceWith(wrap);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'peek-toggle';
        // An eye; a stroke is drawn through it while the password is on show (see .peek-toggle in the stylesheet).
        button.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>';
        button.setAttribute('aria-label', 'Show ' + (document.querySelector(`label[for="${input.id}"]`)?.textContent.toLowerCase() ?? 'password'));
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!showing));
        });
        wrap.append(input, button);
        if (wantsFocus) input.focus();
    });

    // Registration only: mark the new password out of 10, the way the show marks its dogs.
    // It is only a guide; the server makes the real check.
    const password = document.querySelector('#password[autocomplete="new-password"]');
    if (!password) return;

    const note = (after, id) => {
        const p = document.createElement('p');
        p.className = 'live-note';
        p.id = id;
        p.setAttribute('role', 'status');
        after.closest('.field').append(p);
        return p;
    };
    const meter = document.createElement('div');
    meter.className = 'meter';
    meter.setAttribute('aria-hidden', 'true');
    meter.append(document.createElement('span'));
    password.closest('.field').append(meter);
    const strength = note(password, 'password-strength');

    function mark(value) {
        if (value.length === 0) return null;
        const kinds = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^A-Za-z0-9]/].filter(kind => kind.test(value)).length;
        const score = Math.min(10, value.length * 0.5 + kinds * 1.25 - (value.length < 8 ? 3 : 0));
        return Math.max(0.5, Math.round(score * 2) / 2);
    }
    function update() {
        const score = mark(password.value);
        meter.style.setProperty('--score', score ?? 0);
        strength.textContent = score === null ? '' : `Password score: ${score.toFixed(1)} out of 10${password.value.length < 8 ? ', too short' : score >= 8 ? ', strong' : score >= 5.5 ? ', fair' : ', weak'}`;
    }
    password.addEventListener('input', update);
})();
