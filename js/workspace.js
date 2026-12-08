(() => {
    const body = document.body;
    if (!body.classList.contains('ws-app')) return;
    const sidebar = document.querySelector('.ws-sidebar');
    const toggle = document.querySelector('[data-ws-toggle]');
    const overlay = document.querySelector('[data-ws-close]');
    const frame = document.querySelector('.ws-frame');
    const mobile = matchMedia('(max-width: 780px)');
    let collapsed = false;
    try { collapsed = localStorage.getItem('controlpo.sidebar') === 'compact'; } catch {}
    const sync = (open = false) => {
        body.classList.toggle('ws-collapsed', !mobile.matches && collapsed);
        body.classList.toggle('ws-drawer', mobile.matches && open);
        overlay.hidden = !(mobile.matches && open);
        sidebar.inert = mobile.matches && !open;
        frame.inert = mobile.matches && open;
        toggle.setAttribute('aria-expanded', String(mobile.matches ? open : !collapsed));
        sidebar.querySelectorAll('.ws-group>a').forEach(link => {
            link.setAttribute('aria-label', link.title);
        });
    };
    sync();
    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            sync(true);
            sidebar.querySelector('a').focus();
        } else {
            collapsed = !collapsed;
            try { localStorage.setItem('controlpo.sidebar', collapsed ? 'compact' : 'expanded'); } catch {}
            sync();
        }
    });
    const closeDrawer = () => { sync(); toggle.focus(); };
    overlay.addEventListener('click', closeDrawer);
    mobile.addEventListener('change', () => sync());
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && body.classList.contains('ws-drawer')) closeDrawer();
        if (event.key === 'Escape') {
            const open = document.querySelector('.ws-popover[open]');
            if (open) { open.open = false; open.querySelector('summary').focus(); }
        }
        if (event.key === 'Tab' && body.classList.contains('ws-drawer')) {
            const links = [...sidebar.querySelectorAll('a[href]')];
            const boundary = event.shiftKey ? links[0] : links.at(-1);
            if (document.activeElement === boundary) {
                event.preventDefault();
                (event.shiftKey ? links.at(-1) : links[0]).focus();
            }
        }
    });
    document.addEventListener('toggle', event => {
        if (!event.target.matches?.('.ws-popover[open]')) return;
        if (event.target.matches('.ws-row-actions')) {
            const button = event.target.querySelector('summary').getBoundingClientRect();
            const menu = event.target.querySelector('.ws-menu');
            const left = Math.max(8, button.right - menu.offsetWidth);
            const top = button.bottom + menu.offsetHeight > innerHeight ? button.top - menu.offsetHeight : button.bottom + 4;
            menu.style.setProperty('--ws-menu-left', left + 'px');
            menu.style.setProperty('--ws-menu-top', Math.max(8, top) + 'px');
        }
        document.querySelectorAll('.ws-popover[open]').forEach(menu => {
            if (menu !== event.target) menu.open = false;
        });
    }, true);
    document.addEventListener('scroll', () => {
        document.querySelectorAll('.ws-row-actions[open]').forEach(menu => { menu.open = false; });
    }, true);

    document.querySelectorAll('.ws-content table').forEach(table => {
        if (table.closest('.ws-table-scroll,.table-responsive,.table-scroll')) return;
        const scroll = document.createElement('div');
        scroll.className = 'ws-table-scroll';
        table.before(scroll);
        scroll.append(table);
    });

    const confirmation = document.createElement('dialog');
    confirmation.className = 'ws-dialog';
    confirmation.setAttribute('aria-labelledby', 'ws-confirm-title');
    confirmation.innerHTML = '<form method="dialog"><h2 id="ws-confirm-title">Konfirmasi tindakan</h2><p></p><div class="ws-form-actions"><button class="ws-button" value="cancel" autofocus>Batal</button><button class="ws-button ws-button-danger" value="confirm">Lanjutkan</button></div></form>';
    body.append(confirmation);
    let confirmationTarget;
    let confirmationHandler;
    confirmation.addEventListener('close', () => {
        if (confirmation.returnValue !== 'confirm' || !confirmationTarget) return;
        const target = confirmationTarget;
        const handler = confirmationHandler;
        confirmationTarget = null;
        target.removeAttribute('onclick');
        target.removeAttribute('data-ws-confirm');
        target.click();
        if (handler) target.setAttribute('onclick', handler);
    });

    document.addEventListener('click', event => {
        const action = event.target.closest('[data-ws-confirm],[onclick]');
        const inline = action?.getAttribute('onclick');
        const match = inline?.match(/^\s*return\s+confirm\(\s*(['"])(.*?)\1\s*\)\s*;?\s*$/);
        const message = action?.dataset.wsConfirm || match?.[2];
        if (!message || confirmation.open) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        confirmationTarget = action;
        confirmationHandler = match ? inline : null;
        confirmation.returnValue = '';
        confirmation.querySelector('p').textContent = message;
        confirmation.showModal();
    }, true);

    document.addEventListener('click', event => {
        const hit = event.target.closest('[data-ws-dialog]');
        if (hit) {
            const dialog = document.getElementById(hit.dataset.wsDialog);
            if (dialog?.showModal) {
                if (hit.dataset.wsValues) {
                    const data = JSON.parse(hit.dataset.wsValues);
                    for (const [key, value] of Object.entries(data)) {
                        const input = dialog.querySelector('[name="' + key + '"]');
                        const text = dialog.querySelector('[data-ws-value="' + key + '"]');
                        if (input) input.value = value ?? '';
                        if (text) text.textContent = value ?? '—';
                    }
                }
                hit.closest('details')?.removeAttribute('open');
                dialog.showModal();
            }
        }
        event.target.closest('[data-ws-dismiss]')?.closest('dialog')?.close();
        if (!event.target.closest('.ws-popover')) {
            document.querySelectorAll('.ws-popover[open]').forEach(menu => { menu.open = false; });
        }
    });
    for (const dialog of document.querySelectorAll('.ws-dialog')) {
        dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    }
})();
