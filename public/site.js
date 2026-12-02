document.addEventListener('DOMContentLoaded', () => {
    const tabs = [...document.querySelectorAll('[data-tab]')];

    const activateTab = (tab) => {
        for (const button of tabs) {
            const active = button === tab;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            const panel = document.getElementById(button.dataset.tab);
            panel.classList.toggle('active', active);
            panel.hidden = !active;
        }
    };

    for (const [index, tab] of tabs.entries()) {
        tab.addEventListener('click', () => {
            activateTab(tab);
        });

        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const nextIndex = event.key === 'Home'
                ? 0
                : event.key === 'End'
                    ? tabs.length - 1
                    : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            tabs[nextIndex].focus();
            activateTab(tabs[nextIndex]);
        });
    }

    const commentTab = document.getElementById('tab-comments');
    if (commentTab && window.location.hash === '#comments') {
        activateTab(commentTab);
        document.querySelector('.detail-section')?.scrollIntoView();
    }

    for (const trigger of document.querySelectorAll('[data-news-dialog]')) {
        const dialog = document.getElementById(trigger.dataset.newsDialog);
        if (!dialog) continue;

        trigger.addEventListener('click', (event) => {
            if (typeof dialog.showModal !== 'function') return;
            event.preventDefault();
            dialog.showModal();
        });

        dialog.querySelectorAll('[data-news-dialog-close]').forEach((closeButton) => {
            closeButton.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    }

    const menuToggle = document.querySelector('.mobile-nav-toggle');
    const navigation = document.getElementById('primary-navigation');
    menuToggle?.addEventListener('click', () => {
        const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!expanded));
        menuToggle.setAttribute('aria-label', expanded ? 'Ouvrir le menu' : 'Fermer le menu');
        navigation?.classList.toggle('is-open', !expanded);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('dialog.news-dialog[open]').forEach((dialog) => dialog.close());
            document.querySelectorAll('.account-menu[open]').forEach((menu) => {
                menu.removeAttribute('open');
                menu.querySelector('summary')?.focus();
            });
            menuToggle?.setAttribute('aria-expanded', 'false');
            navigation?.classList.remove('is-open');
        }
    });
});
