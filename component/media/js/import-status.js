const panel = document.querySelector('[data-csc-import-url]');

if (panel) {
    const labels = JSON.parse(panel.dataset.labels);
    const release = document.querySelector('[data-csc-release-url]');
    const installedTag = release.querySelector('[data-csc-installed-tag]');
    const installedUnknown = release.querySelector('[data-csc-installed-unknown]');
    const installedManual = release.querySelector('[data-csc-installed-manual]');
    const releaseTag = release.querySelector('[data-csc-release-tag]');
    const releaseMessage = release.querySelector('[data-csc-release-message]');
    const releaseAsset = release.querySelector('[data-csc-release-asset]');
    const phase = panel.querySelector('[data-csc-phase]');
    const counter = panel.querySelector('[data-csc-counter]');
    const progress = panel.querySelector('[data-csc-progress]');
    const error = panel.querySelector('[data-csc-error]');
    const buttons = document.querySelectorAll('[data-csc-queue-button]');
    const format = new Intl.NumberFormat(document.documentElement.lang);
    const percent = new Intl.NumberFormat(document.documentElement.lang, { style: 'percent' });
    const activePhases = ['queued', 'downloading', 'staging', 'validating', 'applying'];
    let outstanding = panel.dataset.active === '1';
    let releaseRequest;

    const refreshRelease = async () => {
        releaseRequest?.abort();
        releaseRequest = new AbortController();
        const { signal } = releaseRequest;
        try {
            const response = await fetch(release.dataset.cscReleaseUrl, { cache: 'no-store', signal });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error('CSC release status is unavailable.');
            }

            if (signal.aborted) {
                return;
            }

            releaseTag.textContent = payload.data.tag ?? '';
            releaseMessage.textContent = payload.data.message;
            releaseAsset.textContent = payload.data.assetMessage ?? '';
        } catch {
            if (!signal.aborted) {
                releaseTag.textContent = '';
                releaseMessage.textContent = release.dataset.unavailable;
                releaseAsset.textContent = '';
            }
        }
    };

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
            const tag = job?.installed_release_tag ?? '';
            const versionChanged = tag !== installedTag.textContent;
            outstanding = activePhases.includes(state);
            installedTag.textContent = tag;
            installedUnknown.hidden = tag !== '';
            installedManual.hidden = tag === '' || job?.installed_source !== 'upload';
            if (versionChanged) {
                refreshRelease();
            }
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

    refreshRelease();
    refresh();
}
