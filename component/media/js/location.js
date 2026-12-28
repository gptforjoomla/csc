const initialized = new WeakSet();

function initialize(element) {
    if (initialized.has(element)) {
        return;
    }
    initialized.add(element);

    const country = element.querySelector('[data-csc-country]');
    const state = element.querySelector('[data-csc-state]');
    const city = element.querySelector('[data-csc-city]');
    const field = element.querySelector('[data-csc-value]');
    const status = element.querySelector('[data-csc-status]');
    if (field.disabled) {
        return;
    }

    let request;

    function sync() {
        field.value = country.value ? JSON.stringify({
            country: country.value,
            state: Number(state.value),
            city: Number(city.value),
        }) : '';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function reset(select) {
        select.selectedIndex = 0;
        select.options.length = 1;
        select.disabled = true;
        select.removeAttribute('aria-busy');
    }

    async function load(level, select) {
        request?.abort();
        status.textContent = '';
        if (!country.value) {
            return;
        }

        const controller = new AbortController();
        request = controller;
        const url = new URL(element.dataset.endpoint);
        url.searchParams.set('level', level);
        url.searchParams.set('country', country.value);
        if (level === 'cities') {
            url.searchParams.set('state', state.value || '0');
        }

        select.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: controller.signal, credentials: 'same-origin' });
            const payload = await response.json();
            if (!response.ok || !payload.success || !Array.isArray(payload.data)) {
                throw new Error('CSC lookup failed');
            }

            if (!controller.signal.aborted) {
                for (const option of payload.data) {
                    select.add(new Option(option.text, option.value));
                }
                select.disabled = payload.data.length === 0;
                return true;
            }
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = element.dataset.loadError;
            }
        } finally {
            if (request === controller) {
                select.removeAttribute('aria-busy');
                request = undefined;
            }
        }
    }

    country.addEventListener('change', async () => {
        reset(state);
        reset(city);
        sync();
        if (await load('states', state) && !state.value) {
            load('cities', city);
        }
    });
    state.addEventListener('change', () => {
        reset(city);
        sync();
        load('cities', city);
    });
    city.addEventListener('change', sync);
}

function scan(root) {
    root.querySelectorAll('[data-csc-location]').forEach(initialize);
}

scan(document);
document.addEventListener('joomla:updated', () => scan(document));
document.addEventListener('subform-row-add', (event) => scan(event.detail?.row || document));
