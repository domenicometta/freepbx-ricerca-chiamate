document.addEventListener('click', async (event) => {
    if (event.target.closest('[data-rc-print]')) {
        window.print();
        return;
    }
    const dateButton = event.target.closest('[data-rc-date]');
    if (dateButton) {
        dateButton.form.elements.from.value = dateButton.dataset.rcDate;
        dateButton.form.elements.to.value = dateButton.dataset.rcDate;
        return;
    }
    const toggle = event.target.closest('[data-rc-toggle]');
    if (toggle) {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (panel) {
            toggle.setAttribute('aria-expanded', String(panel.hidden));
            panel.hidden = !panel.hidden;
        }
        return;
    }
    const button = event.target.closest('[data-rc-events]');
    if (!button) return;
    const container = button.parentElement.querySelector('.rc-events');
    container.textContent = 'Caricamento degli eventi…';
    button.disabled = true;
    try {
        const response = await fetch(button.dataset.rcEvents, { credentials: 'same-origin' });
        if (!response.ok) throw new Error();
        const result = await response.json();
        if (!result.events.length) {
            container.textContent = 'Nessun evento dettagliato disponibile.';
            return;
        }
        const list = document.createElement('ol');
        result.events.forEach((entry) => {
            const row = document.createElement('li');
            row.textContent = [entry.time, entry.event, entry.stage, entry.extension, entry.channel, entry.peer]
                .filter(Boolean).join(' · ');
            list.appendChild(row);
        });
        container.textContent = result.limited ? 'Sono mostrati i primi 250 eventi.' : '';
        container.appendChild(list);
    } catch (error) {
        container.textContent = 'Eventi non disponibili. Verifica che il registro CEL sia attivo.';
        button.disabled = false;
    }
});
