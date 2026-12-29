const panel = document.querySelector('[data-csc-import-url]');

if (panel) {
    const labels = JSON.parse(panel.dataset.labels);
    const phase = panel.querySelector('[data-csc-phase]');
    const counter = panel.querySelector('[data-csc-counter]');
    const progress = panel.querySelector('[data-csc-progress]');
    const error = panel.querySelector('[data-csc-error]');
    const buttons = document.querySelectorAll('[data-csc-queue-button]');
    const format = new Intl.NumberFormat(document.documentElement.lang);
    const percent = new Intl.NumberFormat(document.documentElement.lang, { style: 'percent' });
    const activePhases = ['queued', 'downloading', 'staging', 'validating', 'applying'];
    let outstanding = panel.dataset.active === '1';

    const refresh = async () => {
        try {
            const response = await fetch(panel.dataset.cscImportUrl, { cache: 'no-store' });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error('CSC import status is unavailable.');
            }

            const job = payload.data;
            const state = job?.phase ?? 'idle';
            const count = Number(job?.progress ?? 0);
            const size = Number(job?.total ?? 0);
            outstanding = activePhases.includes(state);
            phase.textContent = labels[state];
            error.textContent = job?.error ?? '';
            progress.hidden = state !== 'downloading' || size <= 0;
            if (!progress.hidden) {
                progress.max = size;
                progress.value = count;
            }

            let detail = '';
            if (!progress.hidden) {
                detail = percent.format(count / size);
            } else if (['staging', 'validating', 'applying', 'completed'].includes(state)) {
                detail = labels.rows.replace('%s', format.format(count));
            }
            counter.textContent = [job?.release_tag, detail].filter(Boolean).join(' · ');
            buttons.forEach((button) => { button.disabled = outstanding; });
        } catch {
            error.textContent = labels.status_unavailable;
        }

        if (outstanding) {
            setTimeout(refresh, 2000);
        }
    };

    refresh();
}
