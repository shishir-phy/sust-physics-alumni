// Mobile menu, dismissible alerts and confirm-before-submit buttons.
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    document.querySelectorAll('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });

    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (ev) => {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                ev.preventDefault();
            }
        });
    });
});

// Event registration: live total when choosing guests.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-fee]').forEach((form) => {
        const sel = form.querySelector('[data-guests]');
        const out = form.querySelector('[data-total]');
        if (!sel || !out) return;
        const fee = Number(form.dataset.fee), guestFee = Number(form.dataset.guestFee);
        sel.addEventListener('change', () => {
            out.textContent = (fee + Number(sel.value) * guestFee).toLocaleString('en-US') + ' BDT';
        });
    });
});
