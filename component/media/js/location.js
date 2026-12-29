const initialized = new WeakSet();

function initialize(element) {
    if (initialized.has(element) || !window.Choices) {
        return;
    }
    initialized.add(element);

    const levels = ['region', 'subregion', 'country', 'state', 'city'];
    const selects = Object.fromEntries(levels.map((level) => [level, element.querySelector('[data-csc-' + level + ']')]));
    const { region, subregion, country, state, city } = selects;
    const field = element.querySelector('[data-csc-value]');
    const status = element.querySelector('[data-csc-status]');
    const countries = Array.from(country?.options ?? []).slice(1).map((option) => ({
        value: option.value,
        label: option.text,
        stored: option.dataset.store,
        region: Number(option.dataset.region),
        subregion: Number(option.dataset.subregion),
        customProperties: JSON.parse(option.dataset.customProperties ?? '{}'),
    }));
    const stores = new Map(countries.map((option) => [option.value, option.stored]));
    const cityStates = new Map(Array.from(city?.options ?? [], (option) => [option.value, Number(option.dataset.state ?? 0)]));
    const placeholders = new Map(levels.flatMap((level) => {
        const select = selects[level];
        return select ? [[select, select.options[0].text]] : [];
    }));
    const choices = new Map();
    const requests = new Map();
    let searchDelay;

    for (const select of placeholders.keys()) {
        choices.set(select, new window.Choices(select, {
            allowHTML: false,
            itemSelectText: '',
            searchPlaceholderValue: element.dataset.searchPlaceholder,
            noResultsText: element.dataset.noResults,
            noChoicesText: element.dataset.noResults,
            shouldSort: false,
            searchChoices: select !== city,
            searchFields: ['label', 'value', 'customProperties.name', 'customProperties.native'],
            searchResultLimit: 50,
            labelId: select.id + '-label',
        }));
    }

    function sync() {
        const stored = stores.get(country?.value);
        const value = {};
        if (region?.value) {
            value.region = Number(region.value);
            value.subregion = Number(subregion?.value ?? 0);
        }
        if (stored) {
            value.country = element.dataset.countryFormat === 'id' ? Number(stored) : stored;
            value.state = state ? Number(state.value) : (cityStates.get(city?.value) ?? 0);
            value.city = Number(city?.value ?? 0);
        }
        if (element.dataset.scalar === '1') {
            field.value = stored ?? '';
        } else {
            field.value = value.region || value.country ? JSON.stringify(value) : '';
        }
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function replace(select, rows, { preserve = false, term = '', available = false } = {}) {
        if (!select) {
            return;
        }
        const selected = preserve ? select.value : '';
        const fallback = selected ? select.selectedOptions[0]?.text : '';
        const options = [{ value: '', label: placeholders.get(select), selected: !selected, placeholder: true }];
        const values = new Set();
        for (const row of rows) {
            const id = String(row.value);
            values.add(id);
            options.push({ value: id, label: row.label ?? row.text, selected: id === selected, customProperties: row.customProperties });
            if (select === city) {
                cityStates.set(id, Number(row.state));
            }
        }
        if (selected && !values.has(selected) && fallback) {
            options.push({ value: selected, label: fallback, selected: true });
        }
        const widget = choices.get(select);
        widget.setChoices(options, 'value', 'label', true, term === '', true);
        if (options.length > 1 || available) {
            widget.enable();
        } else {
            widget.disable();
        }
    }

    function filterCountries(preserve = false) {
        if (!region || !country) {
            return;
        }
        const regionId = Number(region.value);
        const subregionId = Number(subregion?.value ?? 0);
        const filtered = !regionId ? [] : countries.filter((option) =>
            option.region === regionId && (!subregionId || option.subregion === subregionId));
        replace(country, filtered, { preserve });
    }

    function clear(select) {
        if (select) {
            requests.get(select)?.abort();
            select.removeAttribute('aria-busy');
            replace(select, []);
        }
    }

    function clearCity() {
        clearTimeout(searchDelay);
        cityStates.clear();
        clear(city);
    }

    async function load(select, term = '') {
        const isSubregion = select === subregion;
        if (!select || (isSubregion ? !region?.value : !country?.value)) {
            return;
        }
        const isCity = select === city;
        const controller = new AbortController();
        requests.get(select)?.abort();
        requests.set(select, controller);

        const url = new URL(element.dataset.endpoint);
        url.searchParams.set('level', isSubregion ? 'subregions' : (isCity ? 'cities' : 'states'));
        if (isSubregion) {
            url.searchParams.set('region', region.value);
        } else {
            url.searchParams.set('country', country.value);
        }
        if (isCity) {
            url.searchParams.set('state', state?.value || '0');
            url.searchParams.set('whole_country', state ? '0' : '1');
            url.searchParams.set('search', '1');
            url.searchParams.set('term', term);
        }

        select.setAttribute('aria-busy', 'true');
        status.textContent = '';
        try {
            const response = await fetch(url, { signal: controller.signal, credentials: 'same-origin' });
            const payload = await response.json();
            if (!response.ok || !payload.success || !Array.isArray(payload.data)) {
                throw new Error('CSC lookup failed.');
            }
            if (!controller.signal.aborted) {
                replace(select, payload.data, { preserve: isCity, term, available: isCity });
            }
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = element.dataset.loadError;
            }
        } finally {
            if (requests.get(select) === controller) {
                select.removeAttribute('aria-busy');
            }
        }
    }

    region?.addEventListener('change', () => {
        clear(subregion);
        clear(state);
        clearCity();
        filterCountries();
        sync();
        load(subregion);
    });

    subregion?.addEventListener('change', () => {
        clear(state);
        clearCity();
        filterCountries();
        sync();
    });

    country?.addEventListener('change', () => {
        clear(state);
        clearCity();
        sync();
        load(state);
        load(city);
    });

    state?.addEventListener('change', () => {
        clearCity();
        sync();
        load(city);
    });

    city?.addEventListener('change', sync);
    // The browser's input event also covers clearing the search and input-method composition.
    city?.closest('.choices')?.addEventListener('input', (event) => {
        if (!event.target.matches('.choices__input--cloned') || event.isComposing) {
            return;
        }
        clearTimeout(searchDelay);
        requests.get(city)?.abort();
        const term = event.target.value;
        searchDelay = setTimeout(() => load(city, term), 250);
    });
    if (region && country) {
        filterCountries(true);
    }
}

function scan(root) {
    root.querySelectorAll('[data-csc-location]').forEach(initialize);
}

scan(document);
document.addEventListener('joomla:updated', () => scan(document));
document.addEventListener('subform-row-add', (event) => scan(event.detail?.row || document));
