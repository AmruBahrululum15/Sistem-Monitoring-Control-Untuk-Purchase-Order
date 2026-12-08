document.querySelectorAll('.eye').forEach(button => {
    button.addEventListener('click', () => {
        const field = document.getElementById(button.getAttribute('aria-controls'));
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

document.querySelectorAll('[data-strength]').forEach(field => {
    const widget = field.closest('.field').querySelector('.strength');
    const meter = widget.querySelector('meter');
    const label = widget.querySelector('span');
    const update = () => {
        const value = field.value;
        const length = Array.from(value).length;
        const score = length < 12 ? (length ? 1 : 0)
            : Math.min(4, 2 + Number(length >= 16) + Number(length >= 22 || /\s+\S/.test(value)));
        widget.hidden = !length;
        meter.value = score;
        label.textContent = ['', 'Too short', 'Fair', 'Good', 'Strong'][score];
    };
    field.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-cooldown]').forEach(button => {
    const label = button.querySelector('span');
    const text = label.textContent;
    const end = Date.now() + Number(button.dataset.cooldown) * 1000;
    const tick = () => {
        const seconds = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        button.disabled = seconds > 0;
        label.textContent = seconds ? text + ' (' + seconds + 's)' : text;
        if (seconds) setTimeout(tick, 250);
    };
    tick();
});

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', event => {
        const button = event.submitter;
        if (!button || !button.classList.contains('primary')) return;
        button.classList.add('busy');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    });
});
window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    document.querySelectorAll('.busy').forEach(button => {
        button.classList.remove('busy');
        button.disabled = false;
        button.removeAttribute('aria-busy');
    });
});

